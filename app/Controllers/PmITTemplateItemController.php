<?php
class PmITTemplateItemController extends PmITController
{
    public function index(): void
    {
        $id = (int)$this->input('template_id', '0');
        $this->redirect($id ? '/pm-it/templates/' . $id : '/pm-it/templates');
    }
    public function create(): void
    {
        $this->form();
    }
    public function edit(int $id): void
    {
        $this->form($id);
    }
    private function form(int $id = 0): void
    {
        $this->read(function () use ($id) {
            $row = $id ? $this->wf()->items->requireRow($id) : ['pm_it_template_id' => (int)$this->input('template_id', '0')];
            if (!$id && $row['pm_it_template_id'] > 0) {
                $items = $this->wf()->items->forTemplate($row['pm_it_template_id']);
                $row['sequence_no'] = $items ? max(array_column($items, 'sequence_no')) + 1 : 1;
            }
            $this->page('catalog_form', ['kind' => 'item', 'row' => $row, 'templates' => $this->wf()->templates->listing()]);
        });
    }
    public function store(): void
    {
        $this->change(fn() => $this->wf()->saveItem($_POST), '/pm-it/items/create?template_id=' . (int)$this->input('pm_it_template_id', '0'), fn($id) => '/pm-it/templates/' . $this->wf()->items->requireRow($id)['pm_it_template_id']);
    }
    public function update(int $id): void
    {
        $this->change(fn() => $this->wf()->saveItem($_POST, $id), '/pm-it/items/' . $id . '/edit', fn() => '/pm-it/templates/' . $this->wf()->items->requireRow($id)['pm_it_template_id']);
    }
    public function destroy(int $id): void
    {
        $this->change(fn() => $this->wf()->deleteItem($id), '/pm-it/templates', fn($template) => '/pm-it/templates/' . $template);
    }
}
