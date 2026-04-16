<?php

declare(strict_types=1);

namespace App\Todo\Http;

use App\Todo\Application\TodoService;
use App\Todo\Domain\TodoNotFoundException;
use Marko\Routing\Attributes\Get;
use Marko\Routing\Attributes\Post;
use Marko\Routing\Http\Request;
use Marko\Routing\Http\Response;
use Marko\Session\Contracts\SessionInterface;
use Marko\Validation\Contracts\ValidatorInterface;
use Marko\View\ViewInterface;

final readonly class TodoController
{
    public function __construct(
        private TodoService $service,
        private ViewInterface $view,
        private ValidatorInterface $validator,
        private SessionInterface $session,
    ) {}

    #[Get('/')]
    public function index(Request $request): Response
    {
        $filter = $this->normalizedFilter($request->query('filter', 'all'));
        $editingId = $this->editingId($request->query('editing'));

        $errors = $this->session->flash()->get('errors');
        $oldTitle = $this->session->flash()->get('old_title');
        $editErrorId = $this->flashScalar($this->session->flash()->get('edit_error_id'));
        $editErrors = $this->session->flash()->get('edit_errors');
        $oldEditTitle = $this->flashScalar($this->session->flash()->get('edit_old_title'));
        $showEditState = $editingId !== null && (string) $editErrorId === (string) $editingId;

        return $this->view->render('todo::home', [
            'filter' => $filter,
            'todos' => $this->service->list($filter),
            'counts' => $this->service->counts(),
            'errors' => $errors,
            'oldTitle' => $oldTitle[0] ?? '',
            'editingId' => $editingId,
            'editErrors' => $showEditState ? $editErrors : [],
            'oldEditTitle' => $showEditState ? $oldEditTitle : '',
        ]);
    }

    #[Post('/todos')]
    public function store(Request $request): Response
    {
        $title = (string) $request->post('title', '');
        $errors = $this->validator->validate(
            ['title' => $title],
            ['title' => 'required|string|max:255'],
        );

        if ($errors->isNotEmpty()) {
            $this->session->flash()->set('errors', ['Title is required']);
            $this->session->flash()->set('old_title', [$title]);

            return Response::redirect('/');
        }

        $this->service->create($title);

        return Response::redirect('/');
    }

    #[Post('/todos/{id}/update')]
    public function update(int $id, Request $request): Response
    {
        $title = (string) $request->post('title', '');
        $errors = $this->validator->validate(
            ['title' => $title],
            ['title' => 'required|string|max:255'],
        );

        if ($errors->isNotEmpty()) {
            $this->session->flash()->set('edit_error_id', [(string) $id]);
            $this->session->flash()->set('edit_errors', ['Title is required']);
            $this->session->flash()->set('edit_old_title', [$title]);

            return Response::redirect($this->editingRedirectUrl($request, $id));
        }

        try {
            $this->service->updateTitle($id, $title);
        } catch (TodoNotFoundException) {
            $this->session->flash()->set('errors', ['Todo not found']);

            return Response::redirect($this->redirectUrlForFilter($request));
        }

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    #[Post('/todos/clear-completed')]
    public function clearCompleted(Request $request): Response
    {
        $this->service->clearCompleted();

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    #[Post('/todos/{id}/toggle')]
    public function toggle(int $id, Request $request): Response
    {
        try {
            $this->service->toggle($id);
        } catch (TodoNotFoundException) {
            $this->session->flash()->set('errors', ['Todo not found']);

            return Response::redirect($this->redirectUrlForFilter($request));
        }

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    #[Post('/todos/{id}/delete')]
    public function destroy(int $id, Request $request): Response
    {
        try {
            $this->service->delete($id);
        } catch (TodoNotFoundException) {
            $this->session->flash()->set('errors', ['Todo not found']);

            return Response::redirect($this->redirectUrlForFilter($request));
        }

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    private function redirectUrlForFilter(Request $request): string
    {
        $filter = $this->normalizedFilter($request->post('filter', 'all'));

        return '/?filter=' . rawurlencode($filter);
    }

    private function editingRedirectUrl(Request $request, int $id): string
    {
        return $this->redirectUrlForFilter($request) . '&editing=' . rawurlencode((string) $id);
    }

    private function normalizedFilter(mixed $filter): string
    {
        if (!is_string($filter) || !in_array($filter, ['all', 'active', 'completed'], true)) {
            return 'all';
        }

        return $filter;
    }

    private function editingId(mixed $editing): ?int
    {
        if (!is_string($editing) && !is_int($editing)) {
            return null;
        }

        $editingId = filter_var($editing, FILTER_VALIDATE_INT);

        return is_int($editingId) && $editingId > 0 ? $editingId : null;
    }

    private function flashScalar(mixed $value): string|int|null
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (is_string($value) || is_int($value)) {
            return $value;
        }

        return null;
    }
}
