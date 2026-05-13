@extends('layouts.app')
@section('title','Миний дүнгүүд')
@section('page-title','📊 Миний дүнгүүд')
@section('page-subtitle','Бүх шалгалтын түүх')

@section('content')
<div class="card" style="overflow:hidden;">
  <div style="padding:18px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
    <span style="font-size:14px;font-weight:800;color:var(--text);">Нийт {{ $sessions->total() }} шалгалт</span>
    <a href="{{ route('exams.index') }}" class="btn btn-primary" style="padding:8px 16px;">+ Шалгалт өгөх</a>
  </div>
  <table style="width:100%;border-collapse:collapse;">
    <thead><tr style="background:var(--surface-2);border-bottom:1px solid var(--border);">
      @foreach(['Шалгалт','Хичээл','Оноо','Дүн','Хугацаа','Огноо'] as $h)
      <th style="padding:11px 16px;font-size:11px;font-weight:800;color:var(--text-3);text-transform:uppercase;text-align:left;">{{ $h }}</th>
      @endforeach
    </tr></thead>
    <tbody>
      @forelse($sessions as $s)
      @php $gc=['A'=>['#34d399','rgba(16,185,129,0.1)'],'B'=>['#60a5fa','rgba(59,130,246,0.1)'],'C'=>['#fbbf24','rgba(245,158,11,0.1)'],'D'=>['#fb923c','rgba(249,115,22,0.1)'],'F'=>['#f87171','rgba(239,68,68,0.1)']]; $g=$gc[$s->grade]??['#94a3b8','rgba(148,163,184,0.1)']; @endphp
      <tr class="table-row" style="border-bottom:1px solid var(--border);">
        <td style="padding:12px 16px;"><a href="{{ route('exams.results',$s) }}" style="font-size:13px;font-weight:700;color:var(--text);text-decoration:none;" onmouseover="this.style.color='#818cf8'" onmouseout="this.style.color='var(--text)'">{{ Str::limit($s->exam->title_mn ?: $s->exam->title, 38) }}</a></td>
        <td style="padding:12px 16px;font-size:12px;color:var(--text-3);">{{ $s->exam->subject?->name_mn ?? 'Нийт' }}</td>
        <td style="padding:12px 16px;font-size:13px;font-weight:800;color:var(--text);">{{ $s->score }}/{{ $s->total_questions }}</td>
        <td style="padding:12px 16px;"><span style="padding:3px 10px;border-radius:99px;font-size:12px;font-weight:800;color:{{ $g[0] }};background:{{ $g[1] }};">{{ $s->grade }} · {{ $s->percentage }}%</span></td>
        <td style="padding:12px 16px;font-size:12px;color:var(--text-3);">{{ $s->time_taken_formatted }}</td>
        <td style="padding:12px 16px;font-size:12px;color:var(--text-3);">{{ $s->created_at->format('Y.m.d H:i') }}</td>
      </tr>
      @empty
      <tr><td colspan="6" style="padding:48px;text-align:center;color:var(--text-3);">
        <div style="font-size:36px;margin-bottom:8px;">📝</div>
        <div>Шалгалт өгөөгүй байна</div>
      </td></tr>
      @endforelse
    </tbody>
  </table>
  <div style="padding:12px 16px;border-top:1px solid var(--border);">{{ $sessions->links() }}</div>
</div>
@endsection
