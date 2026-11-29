<?php

declare(strict_types=1);

namespace Yireo\TaxClassManager\Test\Integration\Plugin;

use Loki\AdminComponents\Form\Action\DeleteAction;
use Magento\Framework\App\Area;
use Magento\Framework\Config\ScopeInterface;
use Magento\Framework\Interception\PluginListInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\TaxClassManager\Plugin\ProtectDefaultTaxClassPlugin;

final class ProtectDefaultTaxClassPluginTest extends TestCase
{
    private const PLUGIN_NAME = 'Yireo_TaxClassManager::protectDefaultTaxClass';

    #[AppArea('adminhtml')]
    public function testPluginIsRegisteredInAdminhtml(): void
    {
        $pluginInfo = $this->getPluginInfo(Area::AREA_ADMINHTML);

        $this->assertArrayHasKey(self::PLUGIN_NAME, $pluginInfo);
        $this->assertSame(ProtectDefaultTaxClassPlugin::class, $pluginInfo[self::PLUGIN_NAME]['instance']);
    }

    #[AppArea('frontend')]
    public function testPluginIsNotRegisteredInFrontend(): void
    {
        $this->assertArrayNotHasKey(self::PLUGIN_NAME, $this->getPluginInfo(Area::AREA_FRONTEND));
    }

    private function getPluginInfo(string $area): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(ScopeInterface::class)->setCurrentScope($area);

        $pluginList = $objectManager->get(PluginListInterface::class);
        if (method_exists($pluginList, 'reset')) {
            $pluginList->reset();
        }

        return (array)$pluginList->get(DeleteAction::class, []);
    }
}
