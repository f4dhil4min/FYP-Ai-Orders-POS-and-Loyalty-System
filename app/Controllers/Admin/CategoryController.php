<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class CategoryController extends BaseController
{
    protected $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
    }

    /** List (global categories) */
    public function index()
    {
        $categories = $this->categoryModel
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('admin/categories/list', [
            'title'      => 'Category Management',
            'categories' => $categories,
        ]);
    }

    /** Form: create */
    public function create()
    {
        return view('admin/categories/create', [
            'title' => 'Add New Category',
        ]);
    }

    /** Store (global, no branch, no sort_order) */
    public function store()
    {
        $rules = [
            'name'   => 'required|min_length[2]|max_length[100]',
            'status' => 'required|in_list[0,1]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name = trim($this->request->getPost('name'));

        // Block duplicate category name globally
        $exists = $this->categoryModel->where('name', $name)->first();
        if ($exists) {
            return redirect()->back()->withInput()
                   ->with('error', 'Category name already exists.');
        }

        $slug = $this->makeUniqueSlug($this->slugify($name));

        $data = [
            'name'        => $name,
            'slug'        => $slug,
            'description' => $this->request->getPost('description') ?: null,
            'status'      => (int)$this->request->getPost('status'),
            'created_at'  => date('Y-m-d H:i:s'),
        ];

        try {
            $this->categoryModel->insert($data);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Create failed: '.$e->getMessage());
        }

        return redirect()->to('admin/categories')->with('success', 'Category added successfully.');
    }

    /** Form: edit */
    public function edit($id)
    {
        $cat = $this->categoryModel->find($id);
        if (!$cat) {
            return redirect()->to('admin/categories')->with('error', 'Category not found.');
        }

        return view('admin/categories/edit', [
            'title'    => 'Edit Category',
            'category' => $cat,
        ]);
    }

    /** Update (global, no branch, no sort_order) */
    public function update($id)
    {
        $cat = $this->categoryModel->find($id);
        if (!$cat) {
            return redirect()->to('admin/categories')->with('error', 'Category not found.');
        }

        $rules = [
            'name'   => 'required|min_length[2]|max_length[100]',
            'status' => 'required|in_list[0,1]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        $name = trim($this->request->getPost('name'));

        // Block duplicate name globally (ignore current)
        $exists = $this->categoryModel->where('name', $name)
                   ->where('id !=', $id)->first();
        if ($exists) {
            return redirect()->back()->withInput()
                   ->with('error', 'Category name already exists.');
        }

        $update = [
            'name'        => $name,
            'description' => $this->request->getPost('description') ?: null,
            'status'      => (int)$this->request->getPost('status'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        if ($name !== ($cat['name'] ?? '')) {
            $update['slug'] = $this->makeUniqueSlug($this->slugify($name), (int)$id);
        }

        try {
            $this->categoryModel->update($id, $update);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error', 'Update failed: '.$e->getMessage());
        }

        return redirect()->to('admin/categories')->with('success', 'Category updated successfully.');
    }

    /** Delete */
    public function delete($id)
    {
        $cat = $this->categoryModel->find($id);
        if (!$cat) {
            return redirect()->to('admin/categories')->with('error', 'Category not found.');
        }

        try {
            $this->categoryModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('admin/categories')->with('error', 'Delete failed: '.$e->getMessage());
        }

        return redirect()->to('admin/categories')->with('success', 'Category deleted successfully.');
    }

    /** Bulk delete */
    public function bulkDelete()
    {
        $ids = (array)$this->request->getPost('ids');
        $ids = array_values(array_filter(array_map('intval', $ids), static fn($v)=>$v>0));

        if (empty($ids)) {
            return redirect()->back()->with('error', 'No categories selected.');
        }

        try {
            $this->categoryModel->whereIn('id', $ids)->delete();
        } catch (DatabaseException $e) {
            return redirect()->back()->with('error', 'Bulk delete failed: '.$e->getMessage());
        }

        return redirect()->to(site_url('admin/categories'))
                         ->with('success', count($ids).' category(ies) deleted.');
    }

    /* ---------- helpers ---------- */

    private function slugify(string $str): string
    {
        $s = strtolower($str);
        $s = preg_replace('/[^a-z0-9]+/i', '-', $s);
        $s = trim($s, '-');
        return $s ?: 'category';
    }

    /** Ensure slug uniqueness globally */
    private function makeUniqueSlug(string $base, int $ignoreId = 0): string
    {
        $slug = $base; $suffix = 2;
        while (true) {
            $builder = $this->categoryModel->where('slug', $slug);
            if ($ignoreId > 0) $builder->where('id !=', $ignoreId);
            if ($builder->countAllResults() === 0) return $slug;
            $slug = $base.'-'.$suffix++;
        }
    }
}
