<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class EventCategoryController extends BaseController
{
    public function index(): string
    {
        $categoryModel = new EventCategoryModel();
        $eventModel    = new EventModel();

        $categories = $categoryModel->orderBy('id', 'ASC')->findAll();
        $counts     = [];
        foreach ($eventModel->select('category_id')->findAll() as $row) {
            $cid          = (int) $row['category_id'];
            $counts[$cid] = ($counts[$cid] ?? 0) + 1;
        }

        foreach ($categories as &$cat) {
            $cat['event_count'] = $counts[(int) $cat['id']] ?? 0;
        }
        unset($cat);

        return view('admin/event_categories/index', [
            'pageTitle'  => 'Kategori Acara — TIKETIN Admin',
            'heading'    => 'Kategori Acara',
            'activeMenu' => 'categories',
            'categories' => $categories,
        ]);
    }

    public function create(): string
    {
        return view('admin/event_categories/form', [
            'pageTitle'  => 'Tambah Kategori Acara — TIKETIN Admin',
            'heading'    => 'Tambah Kategori Acara',
            'activeMenu' => 'categories',
            'mode'       => 'create',
            'category'   => null,
        ]);
    }

    public function store(): RedirectResponse
    {
        $name = trim((string) $this->request->getPost('category_name'));
        $slug = trim((string) $this->request->getPost('slug'));
        if ($slug === '' && $name !== '') {
            $slug = url_title($name, '-', true);
        }

        $rules = [
            'category_name' => 'required|min_length[2]|max_length[100]|is_unique[event_categories.category_name]',
            'description'   => 'permit_empty|string',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $categoryModel = new EventCategoryModel();
        $uniqueSlug    = $this->generateUniqueSlug($categoryModel, $slug ?: 'kategori');

        $newId = $categoryModel->insert([
            'category_name' => $name,
            'slug'          => $uniqueSlug,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ], true);

        if ($newId === false) {
            return redirect()->back()->withInput()->with('errors', $categoryModel->errors());
        }

        $this->logActivity('admin.category.created', "Menambahkan kategori acara #{$newId} ({$name}).");

        return redirect()->to(site_url('admin/event-categories'))
            ->with('success', 'Kategori acara berhasil ditambahkan.');
    }

    public function edit(int $id): string
    {
        $categoryModel = new EventCategoryModel();
        $category      = $categoryModel->find($id);

        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori acara tidak ditemukan.');
        }

        return view('admin/event_categories/form', [
            'pageTitle'  => 'Edit Kategori Acara — TIKETIN Admin',
            'heading'    => 'Edit Kategori Acara',
            'activeMenu' => 'categories',
            'mode'       => 'edit',
            'category'   => $category,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $categoryModel = new EventCategoryModel();
        $category      = $categoryModel->find($id);

        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori acara tidak ditemukan.');
        }

        $name = trim((string) $this->request->getPost('category_name'));
        $slug = trim((string) $this->request->getPost('slug'));
        if ($slug === '' && $name !== '') {
            $slug = url_title($name, '-', true);
        }

        $rules = [
            'category_name' => "required|min_length[2]|max_length[100]|is_unique[event_categories.category_name,id,{$id}]",
            'description'   => 'permit_empty|string',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $uniqueSlug = $this->generateUniqueSlug($categoryModel, $slug ?: $category['slug'], $id);

        $categoryModel->skipValidation(true)->update($id, [
            'category_name' => $name,
            'slug'          => $uniqueSlug,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        $this->logActivity('admin.category.updated', "Memperbarui kategori acara #{$id} ({$name}).");

        return redirect()->to(site_url('admin/event-categories'))
            ->with('success', 'Kategori acara berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $categoryModel = new EventCategoryModel();
        $category      = $categoryModel->find($id);

        if ($category === null) {
            throw PageNotFoundException::forPageNotFound('Kategori acara tidak ditemukan.');
        }

        $categoryModel->delete($id);
        $this->logActivity('admin.category.deleted', "Menghapus (soft delete) kategori acara #{$id} ({$category['category_name']}).");

        return redirect()->to(site_url('admin/event-categories'))
            ->with('success', 'Kategori acara berhasil dihapus.');
    }

    private function generateUniqueSlug(EventCategoryModel $model, string $baseSlug, ?int $ignoreId = null): string
    {
        $clean = url_title($baseSlug, '-', true) ?: 'kategori';
        $slug  = $clean;
        $i     = 2;

        while (true) {
            $query = $model->withDeleted()->where('slug', $slug);
            if ($ignoreId !== null) {
                $query->where('id !=', $ignoreId);
            }
            if ($query->first() === null) {
                return $slug;
            }
            $slug = $clean . '-' . $i;
            $i++;
        }
    }
}
