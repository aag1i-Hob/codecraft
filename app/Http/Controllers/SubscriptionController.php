<?php

namespace App\Http\Controllers;

use App\Mail\SubscriptionApprovedMail;
use App\Models\CouponCode;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class SubscriptionController extends Controller
{
    public function index()
    {
        // Багш хэрэглэгч premium хуудас руу орвол багшийн premium хуудас руу шилжүүлнэ
        if (Auth::user()->isTeacher()) {
            return redirect()->route('teacher.premium');
        }

        $plans      = Subscription::plansWithPrices();
        $currentSub = Auth::user()->activeSubscription()->first();
        return view('premium.index', compact('plans', 'currentSub'));
    }

    public function teacherPremium()
    {
        $plans      = Subscription::plansWithPrices();
        $currentSub = Auth::user()->activeSubscription()->first();
        return view('teacher.premium', compact('plans', 'currentSub'));
    }

    public function checkout(Request $request)
    {
        $request->validate(['plan' => 'required|in:monthly,quarterly,biannual,yearly,lifetime']);
        $plans    = Subscription::plansWithPrices();
        $plan     = $request->plan;
        $planInfo = $plans[$plan];
        $qpayInfo = [
            'qr_url'       => config('eyesh.qpay_qr_url', ''),
            'account'      => config('eyesh.bank_account', ''),
            'bank_name'    => config('eyesh.bank_name', 'Хаан банк'),
            'account_name' => config('eyesh.bank_account_name', 'EYESH AI'),
        ];
        return view('premium.checkout', compact('plan', 'planInfo', 'qpayInfo'));
    }

    public function submitPayment(Request $request)
    {
        $request->validate([
            'plan'           => 'required|in:monthly,quarterly,biannual,yearly,lifetime',
            'payment_method' => 'required|in:qpay,bank_transfer',
            'payment_proof'  => 'required|image|max:5120',
        ]);

        $plans     = Subscription::plansWithPrices();
        $plan      = $plans[$request->plan];
        $proofPath = $request->file('payment_proof')->store('payment_proofs', 'public');

        Subscription::create([
            'user_id'        => Auth::id(),
            'plan'           => $request->plan,
            'status'         => 'pending',
            'payment_method' => $request->payment_method,
            'amount'         => $plan['price'],
            'transaction_id' => $request->transaction_id,
            'payment_proof'  => $proofPath,
        ]);

        return redirect()->route('premium.pending')
            ->with('success', 'Төлбөрийн мэдээлэл илгээгдлээ! 1-24 цагт баталгаажна.');
    }

    public function applyCoupon(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $coupon = CouponCode::where('code', strtoupper($request->code))->first();

        if (!$coupon || !$coupon->isValid()) {
            return back()->withErrors(['code' => 'Купон код буруу эсвэл хугацаа дууссан байна.']);
        }

        $plans = Subscription::plansWithPrices();
        $plan  = $plans[$coupon->plan];

        Subscription::create([
            'user_id'        => Auth::id(),
            'plan'           => $coupon->plan,
            'status'         => 'active',
            'payment_method' => 'coupon',
            'amount'         => 0,
            'transaction_id' => $coupon->code,
            'starts_at'      => now(),
            'expires_at'     => $plan['months'] ? now()->addMonths($plan['months']) : null,
            'approved_at'    => now(),
        ]);

        $coupon->increment('used_count');

        return redirect()->route('dashboard')
            ->with('success', '🎉 Premium эрх идэвхжлээ! ' . $plan['label'] . ' хүртэл хүчинтэй.');
    }

    public function pending()
    {
        $subscription = Subscription::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->latest()
            ->first();
        return view('premium.pending', compact('subscription'));
    }

    public function adminIndex()
    {
        $pending = Subscription::where('status', 'pending')->with('user')->latest()->get();
        $active  = Subscription::where('status', 'active')->with('user')->latest()->paginate(20);
        return view('admin.subscriptions.index', compact('pending', 'active'));
    }

    public function approve(Subscription $subscription)
    {
        $plans  = Subscription::plansWithPrices();
        $months = $plans[$subscription->plan]['months'] ?? null;

        $subscription->update([
            'status'      => 'active',
            'starts_at'   => now(),
            'expires_at'  => $months ? now()->addMonths($months) : null,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        // Email мэдэгдэл хэрэглэгч рүү илгээх
        try {
            $subscription->load('user');
            Mail::to($subscription->user->email)
                ->send(new SubscriptionApprovedMail($subscription->user, $subscription));
        } catch (\Exception $e) {
            \Log::warning("Subscription approval email failed: " . $e->getMessage());
        }

        return back()->with('success', $subscription->user->name . 'ын Premium эрх идэвхжлээ!');
    }

    public function reject(Request $request, Subscription $subscription)
    {
        $subscription->update(['status' => 'cancelled', 'notes' => $request->reason]);
        return back()->with('success', 'Хүсэлт цуцлагдлаа.');
    }

    public function createCoupon(Request $request)
    {
        $request->validate([
            'code'     => 'required|string|max:20|unique:coupon_codes,code',
            'plan'     => 'required|in:monthly,quarterly,biannual,yearly,lifetime',
            'max_uses' => 'required|integer|min:1',
        ]);

        CouponCode::create([
            'code'             => strtoupper($request->code),
            'plan'             => $request->plan,
            'discount_percent' => 100,
            'max_uses'         => $request->max_uses,
            'expires_at'       => $request->expires_at ?: null,
        ]);

        return back()->with('success', 'Купон код үүслээ!');
    }
}
