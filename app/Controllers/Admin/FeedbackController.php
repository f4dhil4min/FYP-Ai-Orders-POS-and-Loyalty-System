<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\FeedbackModel;
use App\Models\BranchModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class FeedbackController extends BaseController
{
    protected $feedbackModel;
    protected $branchModel;
    protected $userModel;

    public function __construct()
    {
        $this->feedbackModel = new FeedbackModel();
        $this->branchModel   = new BranchModel();
        $this->userModel     = new UserModel();
    }

    public function index()
    {
        $rows = $this->feedbackModel
            ->select('feedbacks.*, users.name AS user_name, users.email AS user_email, branches.name AS branch_name')
            ->join('users', 'users.id = feedbacks.user_id', 'left')
            ->join('branches', 'branches.id = feedbacks.branch_id', 'left')
            ->orderBy('feedbacks.id', 'DESC')
            ->findAll();

        return view('admin/feedback/list', [
            'title' => 'Feedback Management',
            'rows'  => $rows
        ]);
    }

    public function view($id)
    {
        $row = $this->feedbackModel
            ->select('feedbacks.*, users.name AS user_name, users.email AS user_email, branches.name AS branch_name')
            ->join('users', 'users.id = feedbacks.user_id', 'left')
            ->join('branches', 'branches.id = feedbacks.branch_id', 'left')
            ->find($id);

        if (!$row) return redirect()->to('admin/feedback')->with('error','Feedback not found.');
        return view('admin/feedback/view', [
            'title' => 'Feedback Detail',
            'row'   => $row
        ]);
    }

    public function updateStatus($id)
    {
        $row = $this->feedbackModel->find($id);
        if (!$row) return redirect()->to('admin/feedback')->with('error','Feedback not found.');

        $status = $this->request->getPost('status');
        if (!in_array($status, ['pending','published','hidden','flagged'], true)) {
            return redirect()->back()->with('error','Invalid status.');
        }

        try {
            $this->feedbackModel->update($id, [
                'status'     => $status,
                'updated_at' => date('Y-m-d H:i:s'),
                'admin_id'   => session('user')['id'] ?? null,
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error','Update failed: '.$e->getMessage());
        }

        return redirect()->back()->with('success','Status updated.');
    }

    public function reply($id)
    {
        $row = $this->feedbackModel->find($id);
        if (!$row) return redirect()->to('admin/feedback')->with('error','Feedback not found.');

        $reply = trim((string)$this->request->getPost('admin_reply'));
        if ($reply === '') {
            return redirect()->back()->with('error','Reply cannot be empty.');
        }

        try {
            $this->feedbackModel->update($id, [
                'admin_reply' => $reply,
                'admin_id'    => session('user')['id'] ?? null,
                'replied_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
                // optional: auto-publish when replied
                // 'status'   => 'published'
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error','Reply failed: '.$e->getMessage());
        }

        return redirect()->back()->with('success','Reply saved.');
    }

    public function delete($id)
    {
        $row = $this->feedbackModel->find($id);
        if (!$row) return redirect()->to('admin/feedback')->with('error','Feedback not found.');

        try { $this->feedbackModel->delete($id); }
        catch (DatabaseException $e) {
            return redirect()->to('admin/feedback')->with('error','Delete failed: '.$e->getMessage());
        }

        return redirect()->to('admin/feedback')->with('success','Feedback deleted.');
    }

    public function bulkDelete()
    {
        $ids = array_values(array_filter(array_map('intval', (array)$this->request->getPost('ids')), fn($v)=>$v>0));
        if (empty($ids)) return redirect()->back()->with('error','No feedback selected.');
        try { $this->feedbackModel->whereIn('id', $ids)->delete(); }
        catch (DatabaseException $e) {
            return redirect()->back()->with('error','Bulk delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/feedback')->with('success', count($ids).' feedback(s) deleted.');
    }
}
