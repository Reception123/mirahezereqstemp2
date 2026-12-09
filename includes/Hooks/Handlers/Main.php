<?php

declare( strict_types = 1 );

namespace Miraheze\MirahezeRequests\Hooks\Handlers;

use MediaWiki\Auth\Hook\ExemptFromAccountCreationThrottleHook;
use MediaWiki\Block\Hook\GetAllBlockActionsHook;
use MediaWiki\Extension\Notifications\AttributeManager;
use MediaWiki\Extension\Notifications\UserLocator;
use MediaWiki\User\Hook\UserGetReservedNamesHook;
use Miraheze\MirahezeRequests\MirahezeRequestsConstants;
use Miraheze\MirahezeRequests\Notifications\EchoRequestPresentationModel;
use Miraheze\MirahezeRequests\Requests\AccountCreator;
use Miraheze\MirahezeRequests\Services\MirahezeRequestsDatabaseService;

class Main implements
	ExemptFromAccountCreationThrottleHook,
	GetAllBlockActionsHook,
	UserGetReservedNamesHook
{

	public function __construct(
		private readonly MirahezeRequestsDatabaseService $dbService,
		private readonly AccountCreator $accountCreator,
	) {
	}

	/**
	 * @inheritDoc
	 * @param string $ip @phan-unused-param
	 */
	public function onExemptFromAccountCreationThrottle( $ip ): bool {
		// keyed on the handler's IP, it would cap approvals per day
		return !$this->accountCreator->isCreating();
	}

	/**
	 * @inheritDoc
	 */
	public function onGetAllBlockActions( &$actions ): void {
		if ( !$this->dbService->isCentralWiki() ) {
			return;
		}

		// 200 is used by Extension:ImportDump.
		$actions['request-account'] = 250;
		$actions['request-localpermissions'] = 251;
	}

	/**
	 * @param array &$notifications
	 * @param array &$notificationCategories
	 * @param array &$icons @phan-unused-param
	 */
	public function onBeforeCreateEchoEvent( &$notifications, &$notificationCategories, &$icons ): void {
		if ( !$this->dbService->isCentralWiki() ) {
			return;
		}

		foreach ( [ 'new-request', 'request-comment', 'request-status-update' ] as $type ) {
			$name = "requestlocalpermissions-$type";

			$notificationCategories[$name] = [
				'priority' => 3,
				'tooltip' => "echo-pref-tooltip-$name",
			];

			$notifications[$name] = [
				AttributeManager::ATTR_LOCATORS => [
					[ [ UserLocator::class, 'locateEventAgent' ] ],
				],
				'category' => $name,
				'group' => 'positive',
				'section' => 'alert',
				'canNotifyAgent' => true,
				'presentation-model' => EchoRequestPresentationModel::class,
				'immediate' => true,
			];
		}
	}

	/**
	 * @inheritDoc
	 */
	public function onUserGetReservedNames( &$reservedUsernames ): void {
		$reservedUsernames[] = MirahezeRequestsConstants::SYSTEM_USER;
	}
}
