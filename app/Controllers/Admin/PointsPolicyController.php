<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PointsPolicyModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class PointsPolicyController extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new PointsPolicyModel();
    }

    public function index()
    {
        $rows = $this->model->orderBy('status','DESC')->orderBy('name','ASC')->findAll();
        return view('admin/points/policies/list', [
            'title' => 'Global Points Policies',
            'rows'  => $rows,
        ]);
    }

    public function create()
    {
        return view('admin/points/policies/create', ['title' => 'Add Points Policy']);
    }

    public function store()
    {
        $rules = [
            'code'         => 'required|alpha_dash|min_length[2]|max_length[40]|is_unique[points_policies.code]',
            'name'         => 'required|min_length[3]|max_length[120]',
            'earn_rate'    => 'required|decimal',
            'redeem_value' => 'required|decimal',
            'expiry_days'  => 'required|integer|greater_than[0]',
            'status'       => 'required|in_list[0,1]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        try {
            $this->model->insert([
                'code'         => strtolower($this->request->getPost('code')),
                'name'         => $this->request->getPost('name'),
                'earn_rate'    => $this->request->getPost('earn_rate'),
                'redeem_value' => $this->request->getPost('redeem_value'),
                'expiry_days'  => (int)$this->request->getPost('expiry_days'),
                'status'       => (int)$this->request->getPost('status'),
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error','Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/points/policies')->with('success','Policy added.');
    }

    public function edit($id)
    {
        $row = $this->model->find($id);
        if (!$row) return redirect()->to('admin/points/policies')->with('error','Policy not found.');
        return view('admin/points/policies/edit', ['title'=>'Edit Points Policy','row'=>$row]);
    }

    public function update($id)
    {
        $row = $this->model->find($id);
        if (!$row) return redirect()->to('admin/points/policies')->with('error','Policy not found.');

        $rules = [
            'code'         => "required|alpha_dash|min_length[2]|max_length[40]|is_unique[points_policies.code,id,{$id}]",
            'name'         => 'required|min_length[3]|max_length[120]',
            'earn_rate'    => 'required|decimal',
            'redeem_value' => 'required|decimal',
            'expiry_days'  => 'required|integer|greater_than[0]',
            'status'       => 'required|in_list[0,1]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        try {
            $this->model->update($id, [
                'code'         => strtolower($this->request->getPost('code')),
                'name'         => $this->request->getPost('name'),
                'earn_rate'    => $this->request->getPost('earn_rate'),
                'redeem_value' => $this->request->getPost('redeem_value'),
                'expiry_days'  => (int)$this->request->getPost('expiry_days'),
                'status'       => (int)$this->request->getPost('status'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error','Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/points/policies')->with('success','Policy updated.');
    }

    public function delete($id)
    {
        $row = $this->model->find($id);
        if (!$row) return redirect()->to('admin/points/policies')->with('error','Policy not found.');
        try { $this->model->delete($id); }
        catch (DatabaseException $e) {
            return redirect()->to('admin/points/policies')->with('error','Delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/points/policies')->with('success','Policy deleted.');
    }

    public function bulkDelete()
    {
        $ids = array_values(array_filter(array_map('intval', (array)$this->request->getPost('ids')), fn($v)=>$v>0));
        if (empty($ids)) return redirect()->back()->with('error','No policies selected.');
        try { $this->model->whereIn('id',$ids)->delete(); }
        catch (DatabaseException $e) {
            return redirect()->back()->with('error','Bulk delete failed: '.$e->getMessage());
        }
        return redirect()->to('admin/points/policies')->with('success',count($ids).' policy(ies) deleted.');
    }
}
