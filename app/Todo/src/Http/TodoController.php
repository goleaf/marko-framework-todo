<?php

declare(strict_types=1);

namespace App\Todo\Http;

use App\Todo\Application\TodoService;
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
        $filter = (string) $request->query('filter', 'all');

        if (!in_array($filter, ['all', 'active', 'completed'], true)) {
            $filter = 'all';
        }

        $errors = $this->session->flash()->get('errors');
        $oldTitle = $this->session->flash()->get('old_title');

        return $this->view->render('todo::home', [
            'filter' => $filter,
            'todos' => $this->service->list($filter),
            'errors' => $errors,
            'oldTitle' => $oldTitle[0] ?? '',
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

    #[Post('/todos/{id}/toggle')]
    public function toggle(int $id, Request $request): Response
    {
        $this->service->toggle($id);

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    #[Post('/todos/{id}/delete')]
    public function destroy(int $id, Request $request): Response
    {
        $this->service->delete($id);

        return Response::redirect($this->redirectUrlForFilter($request));
    }

    private function redirectUrlForFilter(Request $request): string
    {
        $filter = (string) $request->post('filter', 'all');

        if (!in_array($filter, ['all', 'active', 'completed'], true)) {
            $filter = 'all';
        }

        return '/?filter=' . rawurlencode($filter);
    }
}
