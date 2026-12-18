<?php

/** Shared HTTP helpers; each table has its own controller and routes. */
abstract class PmITController extends Controller
{
    private ?PmITWorkflow $workflow = null;
    protected function wf(): PmITWorkflow
    {
        return $this->workflow ??= new PmITWorkflow(Database::connect(), $this->currentUser() ?? []);
    }
    protected function page(string $view, array $data = []): void
    {
        $wf = $this->wf();
        $this->view('pm_it/' . $view, $data + [
            'canManage' => $wf->canManage(),
            'actor' => (int)$this->currentUser()['svp_user_id'],
            'options' => match ($view) {
                'batch_form' => $wf->devices->options(),
                'catalog_form' => $wf->devices->options(['types']),
                'listing' => ($data['section'] ?? '') === 'schedules' && $wf->canManage()
                    && in_array('pending', array_column($data['rows'], 'status'), true)
                    ? $wf->devices->options(['users']) : [],
                default => [],
            },
            'pmError' => Session::flash('pm_error'),
            'old' => Session::flash('pm_old') ?? []
        ]);
    }
    protected function read(callable $fn): void
    {
        try {
            $fn();
        } catch (DomainException $e) {
            $status = in_array($e->getCode(), [403, 404, 409], true) ? $e->getCode() : 422;
            http_response_code($status);
            $this->view('pm_it/error', ['message' => $e->getMessage()]);
        }
    }
    protected function change(callable $fn, string $fallback, callable|string $success): void
    {
        try {
            $result = $fn();
            Session::flash('success', 'บันทึกข้อมูลเรียบร้อย');
            $this->redirect(is_callable($success) ? $success($result) : $success);
        } catch (DomainException $e) {
            if ($e->getCode() === 403) {
                http_response_code(403);
                $this->view('pm_it/error', ['message' => $e->getMessage()]);
                return;
            }
            Session::flash('pm_error', $e->getMessage());
            if ($e->getCode() !== 409) Session::flash('pm_old', $_POST);
            $this->redirect($fallback);
        }
    }
    protected function listPage(string $section): void
    {
        $this->read(function () use ($section) {
            if ($section === 'records') {
                $result = $this->wf()->records->reportRows($_GET, (int)$this->input('page', '1'));
                $this->page('listing', compact('section') + $result);
                return;
            }
            $all = $this->wf()->$section->listing();
            $filtered = PmITReport::filter($all, $_GET);
            $page = max(1, (int)$this->input('page', '1'));
            $total = count($filtered);
            $page = min($page, max(1, (int)ceil($total / 50)));
            $this->page('listing', [
                'section' => $section,
                'rows' => array_slice($filtered, ($page - 1) * 50, 50),
                'total' => $total,
                'page' => $page,
                'statuses' => array_unique(array_filter(array_column($all, 'status')))
            ]);
        });
    }
    protected function exportList(string $section): void
    {
        $this->read(function () use ($section) {
            if ($section === 'audit' && !$this->wf()->canManage()) throw new DomainException('เฉพาะผู้ดูแลระบบหรือผู้จัดการ IT', 403);
            $rows = $section === 'records' ? $this->wf()->records->reportRows($_GET)
                : PmITReport::filter($this->wf()->$section->listing(), $_GET);
            foreach ($rows as &$r) if (($r['status'] ?? '') === 'draft' && isset($r['published_at'])) $r['published_at'] = '';
            unset($r);
            $this->xlsx('pm-it-' . $section, [PmITReport::SECTIONS[$section][0] => PmITReport::sheet($rows)]);
        });
    }
    protected function xlsx(string $name, array $sheets): void
    {
        $this->downloadWorkbook($name, PmITWorkbook::build($sheets));
    }
    protected function downloadWorkbook(string $name, string $bytes): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '-' . date('Ymd') . '.xlsx"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, no-store');
        echo $bytes;
    }
}
