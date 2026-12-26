<?php
/**
 * lfcwikiMessages 的钩子实现。
 *
 * @license GPL-2.0-or-later
 */

namespace LfcwikiMessages;

use MediaWiki\Skin\SkinTemplate;

/**
 * 站内界面行为补丁。
 */
class Hooks {

	/**
	 * 核心内置用户组消息的本站覆盖值。
	 *
	 * 扩展 MessagesDirs 的 i18n JSON 与核心消息合并时按 `+=` 保留核心已有键，
	 * 覆盖不了核心内置组（user、bureaucrat 等，键在 `languages/i18n/userrights/`
	 * 已存在）；这类消息改由 MessagesPreLoad 挂钩在加载前改写，键值随本扩展
	 * 进入版本控制。member/grouppage 保留原模板语法。
	 *
	 * @var array<string, array<string, string>> 小写消息键 => 界面语言码 => 文案
	 */
	private const CORE_GROUP_MESSAGE_OVERRIDES = [
		'group-user' => [
			'zh-hans' => '注册用户',
			'zh-hant' => '註冊用戶',
		],
		'group-user-member' => [
			'zh-hans' => '注册用户',
			'zh-hant' => '註冊用戶',
		],
		'grouppage-user' => [
			'zh-hans' => '{{ns:project}}:注册用户',
			'zh-hant' => '{{ns:project}}:註冊用戶',
		],
		'group-bureaucrat' => [
			'zh-hans' => '行政委员',
			'zh-hant' => '行政委員',
		],
		'group-bureaucrat-member' => [
			'zh-hans' => '行政委员',
			'zh-hant' => '行政委員',
		],
		'grouppage-bureaucrat' => [
			'zh-hans' => '{{ns:project}}:行政委员',
			'zh-hant' => '{{ns:project}}:行政委員',
		],
	];

	/**
	 * 为不存在的分类页补回「阅读」标签。
	 *
	 * MediaWiki 1.4x 的 SkinTemplate::buildContentNavigationUrls 仅在
	 * $title->isKnown() 为真时才生成 views.view（includes/Skin/SkinTemplate.php:1251），
	 * 而不存在的分类页往往仍挂着条目，查看其成员列表仍有意义，
	 * 因此在编辑这类页面时补一个指向 action=view 的标签。
	 *
	 * @param SkinTemplate $skinTemplate
	 * @param array &$contentNavigation 全部导航菜单
	 */
	public static function onSkinTemplateNavigationUniversal(
		SkinTemplate $skinTemplate, array &$contentNavigation
	): void {
		$title = $skinTemplate->getTitle();
		if ( !$title ) {
			return;
		}
		// 只处理分类命名空间下尚不存在的页面
		if ( $title->getNamespace() !== NS_CATEGORY || $title->isKnown() ) {
			return;
		}
		// 核心已生成该标签时不再重复
		if ( isset( $contentNavigation['views']['view'] ) ) {
			return;
		}
		// 已经处在查看动作下则不需要
		$action = $skinTemplate->getRequest()->getVal( 'action', 'view' );
		if ( $action === 'view' ) {
			return;
		}

		$msg = $skinTemplate->msg( 'view-view' );
		if ( !$msg->exists() ) {
			$msg = $skinTemplate->msg( 'view' );
		}

		$contentNavigation['views'] = [
			'view' => [
				'icon' => 'eye',
				'text' => $msg->text(),
				'single-id' => 'ca-view',
				'href' => $title->getLocalURL(),
			],
		] + ( $contentNavigation['views'] ?? [] );
	}

	/**
	 * 覆盖核心内置用户组的系统消息。
	 *
	 * 核心已有键无法由扩展 i18n JSON 改写，这里在消息预加载阶段按本站覆盖值
	 * 改写；未列入映射表的消息原样放行。
	 *
	 * @param string $title 消息标题（首字母大写，非内容语言下可能带 /语言后缀）
	 * @param string|false &$message 待定义消息，初始为 false
	 * @param string $code 语言码
	 */
	public static function onMessagesPreLoad( $title, &$message, $code ): void {
		$key = strtolower( preg_replace( '#/[^/]+$#', '', $title ) );
		if ( isset( self::CORE_GROUP_MESSAGE_OVERRIDES[$key][$code] ) ) {
			$message = self::CORE_GROUP_MESSAGE_OVERRIDES[$key][$code];
		}
	}
}
