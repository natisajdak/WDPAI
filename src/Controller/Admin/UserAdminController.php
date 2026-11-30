<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Domain\Enum\Role;
use App\Domain\Exception\DuplicateValueException;
use App\Domain\Exception\EntityNotFoundException;
use App\Domain\Exception\StateConflictException;
use App\Domain\ValueObject\NewUser;
use App\Http\Exception\NotFoundException;
use App\Http\Request;
use App\Http\Response;
use App\I18n\Translator;
use App\Security\SessionInterface;
use App\Service\UserService;
use App\Validation\Rule\Email;
use App\Validation\Rule\InList;
use App\Validation\Rule\Length;
use App\Validation\Rule\Required;
use App\Validation\Validator;
use App\View\View;

/**
 * Konta użytkowników (/admin/users…). Dostęp ogranicza RoleMiddleware:ADMIN w config/routes.php.
 */
final class UserAdminController extends AbstractController
{
    public function __construct(
        View $view,
        private readonly UserService $users,
        private readonly Validator $validator,
        private readonly Translator $translator,
        private readonly SessionInterface $session,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        return $this->render('admin/users/index', [
            'titleKey' => 'admin.users.title',
            'users' => $this->users->all($this->user($request)),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->renderForm([], ['role' => Role::Operator->value, 'locale' => 'pl']);
    }

    public function store(Request $request): Response
    {
        $input = $request->all();
        $input['email'] = mb_strtolower(trim((string) ($input['email'] ?? '')));

        $result = $this->validator->validate($input, [
            'first_name' => [new Required(), new Length(2, 100)],
            'last_name' => [new Required(), new Length(2, 100)],
            'email' => [new Required(), new Email()],
            'role' => [new Required(), InList::fromEnum(Role::class)],
            'locale' => [new Required(), new InList($this->translator->supportedLocales())],
        ]);
        $old = $result->validated();

        if (!$result->isValid()) {
            return $this->renderForm($result->errors(), $old, 422);
        }

        try {
            $user = $this->users->create($this->user($request), new NewUser(
                role: Role::from((string) $old['role']),
                email: (string) $old['email'],
                firstName: (string) $old['first_name'],
                lastName: (string) $old['last_name'],
                locale: (string) $old['locale'],
            ));
        } catch (DuplicateValueException) {
            return $this->renderForm(['email' => $this->translator->trans('admin.users.error.email_taken')], $old, 422);
        }

        $this->session->flash('success', $this->translator->trans('admin.users.created', ['email' => $user->email]));

        return $this->redirect('/admin/users');
    }

    public function toggleActive(Request $request): Response
    {
        try {
            $user = $this->users->toggleActive($this->user($request), $request->idParam());
            $this->session->flash('success', $this->translator->trans(
                $user->isActive ? 'admin.users.activated' : 'admin.users.deactivated',
                ['name' => $user->fullName()],
            ));
        } catch (StateConflictException $e) {
            $this->session->flash('error', $this->translator->trans($e->messageKey));
        } catch (EntityNotFoundException $e) {
            throw new NotFoundException($e->messageKey);
        }

        return $this->redirect('/admin/users');
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    private function renderForm(array $errors, array $old, int $status = 200): Response
    {
        return $this->render('admin/users/create', [
            'titleKey' => 'admin.users.create_title',
            'errors' => $errors,
            'old' => $old,
            'roles' => Role::cases(),
            'locales' => $this->translator->supportedLocales(),
        ], $status);
    }
}
