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
}
