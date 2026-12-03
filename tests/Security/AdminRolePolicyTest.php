<?php

namespace App\Tests\Security;

use App\Controller\Admin\AdminUserController;
use App\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ControllerAttributeEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\Voter\RoleHierarchyVoter;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\EventListener\IsGrantedAttributeListener;
use Symfony\Component\Yaml\Yaml;

class AdminRolePolicyTest extends TestCase
{
    public static function accessCases(): iterable
    {
        foreach (['index', 'newUser', 'promoteUser', 'toggleUserStatus'] as $action) {
            yield 'admin-'.$action => [$action, ['ROLE_ADMIN'], true];
            yield 'member-'.$action => [$action, ['ROLE_USER'], false];
            yield 'obsolete-role-'.$action => [$action, ['ROLE_SUPER_ADMIN'], false];
        }
    }

    #[DataProvider('accessCases')]
    public function testControllerAuthorization(string $action, array $roles, bool $allowed): void
    {
        $project = dirname(__DIR__, 2);
        $config = Yaml::parse(file_get_contents($project.'/config/packages/security.yaml'));
        $hierarchy = new RoleHierarchy($config['security']['role_hierarchy']);
        $storage = new TokenStorage();
        $user = (new User())->setEmail('test@example.test')->setRoles($roles);
        $storage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $checker = new AuthorizationChecker(
            $storage,
            new AccessDecisionManager([new RoleHierarchyVoter($hierarchy)])
        );

        $listener = new IsGrantedAttributeListener($checker);
        $request = Request::create('/admin/utilisateurs', $action === 'index' ? 'GET' : 'POST');
        $event = new ControllerArgumentsEvent(
            $this->createStub(HttpKernelInterface::class),
            [new AdminUserController(), $action],
            [],
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );
        $attributes = $event->getAttributes(IsGranted::class);
        self::assertNotEmpty($attributes);

        if (!$allowed) {
            $this->expectException(AccessDeniedException::class);
        }

        foreach ($attributes as $attribute) {
            $listener->onKernelControllerAttribute(new ControllerAttributeEvent($attribute, $event));
        }

        self::assertTrue($allowed);
    }
}
