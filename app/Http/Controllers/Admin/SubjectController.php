<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subject;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;

/**
 * Админы хичээлийн сэдэв (Subject) удирдлага.
 * 'Хичээлийн сэдэв' гэдэг нь хүснэгтийн нэр Subject — Mongolian: "Хичээл" (Math, Physics...)
 */
class SubjectController extends BaseAdminController
{
    public function index(AdminStatsService $stats)
    {
        $this->requirePermission('manage_subjects');
        return view('admin.subjects.index', [
            'subjects' => $stats->subjectStats(),
        ]);
    }

    public function store(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_subjects');
        $request->validate([
            'name_mn' => 'required|string|max:100|unique:subjects,name_mn',
            'name'    => 'nullable|string|max:100',
            'color'   => 'nullable|string|max:20',
            'icon'    => 'nullable|string|max:10',
        ]);

        $subject = Subject::create($request->only('name_mn', 'name', 'color', 'icon') + ['is_active' => true]);
        $this->audit('subject.created', $subject);
        $stats->flush();
        return back()->with('success', 'Хичээл нэмэгдлээ!');
    }

    public function update(Request $request, Subject $subject, AdminStatsService $stats)
    {
        $this->requirePermission('manage_subjects');
        $request->validate([
            'name_mn' => "required|string|max:100|unique:subjects,name_mn,{$subject->id}",
            'color'   => 'nullable|string|max:20',
            'icon'    => 'nullable|string|max:10',
        ]);
        $subject->update($request->only('name_mn', 'name', 'color', 'icon'));
        $this->audit('subject.updated', $subject);
        $stats->flush();
        return back()->with('success', 'Хичээл шинэчлэгдлээ!');
    }

    public function toggle(Subject $subject, AdminStatsService $stats)
    {
        $this->requirePermission('manage_subjects');
        $subject->update(['is_active' => !$subject->is_active]);
        $stats->flush();
        return back()->with('success', 'Хичээлийн статус өөрчлөгдлөө.');
    }
}
