<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Miro\Tests\Controller;

use OCA\Miro\AuditLog\Operation;
use OCA\Miro\Controller\ConfigController;
use OCA\Miro\Service\MiroAPIService;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use OCP\Security\ICrypto;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConfigControllerTest extends TestCase {
	/** @var IConfig&MockObject */
	private IConfig $config;
	/** @var ICrypto&MockObject */
	private ICrypto $crypto;
	/** @var MiroAPIService&MockObject */
	private MiroAPIService $miroAPIService;
	private ConfigController $controller;
	/** @var list<CriticalActionPerformedEvent> */
	private array $events = [];

	protected function setUp(): void {
		$this->config = $this->createMock(IConfig::class);
		$this->crypto = $this->createMock(ICrypto::class);
		$this->miroAPIService = $this->createMock(MiroAPIService::class);
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->method('dispatchTyped')
			->willReturnCallback(function (CriticalActionPerformedEvent $event): void {
				$this->events[] = $event;
			});
		$this->controller = new ConfigController(
			'integration_miro',
			$this->createMock(IRequest::class),
			$this->config,
			$this->createMock(IURLGenerator::class),
			$this->createMock(IL10N::class),
			$this->createMock(IInitialState::class),
			$this->miroAPIService,
			$this->crypto,
			$eventDispatcher,
			'alice',
		);
	}

	public function testDisconnectLogsAccountDisconnected(): void {
		$this->controller->setConfig(['token' => '']);

		$this->assertEvents([[Operation::ACCOUNT_DISCONNECTED, 'Miro account of user %s was disconnected', ['userId' => 'alice']]]);
	}

	public function testManualTokenLogsAccountConnected(): void {
		$this->crypto->method('encrypt')->willReturn('encrypted');
		$this->miroAPIService->method('request')->willReturn($this->userInfo());

		$this->controller->setConfig(['token' => 'secret']);

		$this->assertEvents([[Operation::ACCOUNT_CONNECTED, 'User %s connected Miro account %s', ['userId' => 'alice', 'externalUserName' => 'Alice']]]);
	}

	public function testOtherUserConfigLogsNothing(): void {
		$this->controller->setConfig(['search_enabled' => '1']);

		$this->assertEvents([]);
	}

	public function testSensitiveAdminConfigLogsChangedKeyNames(): void {
		$this->crypto->method('encrypt')->willReturn('encrypted');

		$this->controller->setSensitiveAdminConfig(['client_id' => 'id', 'client_secret' => 'secret']);

		$this->assertEvents([[Operation::ADMIN_CONFIG_UPDATED, 'Miro integration admin settings %s were changed', ['changedKeys' => 'client_id, client_secret']]]);
	}

	public function testOauthRedirectLogsAccountConnected(): void {
		$this->config->method('getAppValue')->willReturn('value');
		$this->config->method('getUserValue')->willReturnCallback(
			static fn (string $userId, string $app, string $key) => $key === 'oauth_origin' ? 'settings' : ''
		);
		$this->crypto->method('decrypt')->willReturn('decrypted');
		$this->crypto->method('encrypt')->willReturn('encrypted');
		$this->miroAPIService->method('requestOAuthAccessToken')
			->willReturn(['access_token' => 'token', 'user_id' => '1', 'team_id' => '2', 'scope' => 'boards:read']);
		$this->miroAPIService->method('request')->willReturn($this->userInfo());

		$this->controller->oauthRedirect('code', 'state');

		$this->assertEvents([[Operation::ACCOUNT_CONNECTED, 'User %s connected Miro account %s', ['userId' => 'alice', 'externalUserName' => 'Alice']]]);
	}

	public function testFailedOauthRedirectLogsNothing(): void {
		$this->config->method('getAppValue')->willReturn('value');
		$this->config->method('getUserValue')->willReturn('');
		$this->crypto->method('decrypt')->willReturn('decrypted');
		$this->miroAPIService->method('requestOAuthAccessToken')->willReturn(['error' => 'invalid_grant']);

		$this->controller->oauthRedirect('code', 'state');

		$this->assertEvents([]);
	}

	/**
	 * @return array<string, array<string, string>>
	 */
	private function userInfo(): array {
		return [
			'team' => ['id' => '2', 'name' => 'Team'],
			'user' => ['id' => '1', 'name' => 'Alice'],
		];
	}

	/**
	 * @param list<array{string, string, array<string, string>}> $expected
	 */
	private function assertEvents(array $expected): void {
		$this->assertCount(count($expected), $this->events);
		foreach ($expected as $i => [$operation, $message, $parameters]) {
			$event = $this->events[$i];
			$this->assertSame($message, $event->getLogMessage());
			$this->assertSame($parameters, $event->getParameters());
			if (method_exists($event, 'getOperation')) {
				$this->assertSame($operation, $event->getOperation());
			}
		}
	}
}
