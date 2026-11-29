<?php

declare(strict_types=1);

namespace Yireo\TaxClassManager\Test\Integration\Service;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\TaxClassManager\Service\DefaultTaxClassGuard;
use Yireo\TaxClassManager\Test\Integration\FixtureTrait\CreateTaxClass;

#[DbIsolation(true)]
#[AppIsolation(true)]
final class DefaultTaxClassGuardTest extends TestCase
{
    use CreateTaxClass;

    #[DataProvider('scopeProvider')]
    public function testDefaultTaxClassInAnyScopeIsRefused(string $configPath, string $scopeType): void
    {
        $taxClassId = (int)$this->createTaxClass()->getClassId();
        $this->setDefaultTaxClass($configPath, $taxClassId, $scopeType, $this->getScopeCode($scopeType));

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('it is used in the tax configuration as a default tax class');

        $this->getGuard()->assertCanBeDeleted($taxClassId);
    }

    public static function scopeProvider(): array
    {
        return [
            'default product class' => [
                'tax/classes/default_product_tax_class',
                ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            ],
            'website customer class' => ['tax/classes/default_customer_tax_class', ScopeInterface::SCOPE_WEBSITES],
            'store product class' => ['tax/classes/default_product_tax_class', ScopeInterface::SCOPE_STORES],
        ];
    }

    public function testOtherTaxClassCanBeDeleted(): void
    {
        $taxClassId = (int)$this->createTaxClass()->getClassId();

        $this->getGuard()->assertCanBeDeleted($taxClassId);

        $this->addToAssertionCount(1);
    }

    private function getScopeCode(string $scopeType): ?string
    {
        $storeManager = Bootstrap::getObjectManager()->get(StoreManagerInterface::class);

        return match ($scopeType) {
            ScopeInterface::SCOPE_WEBSITES => $storeManager->getWebsite()->getCode(),
            ScopeInterface::SCOPE_STORES => $storeManager->getStore()->getCode(),
            default => null,
        };
    }

    private function getGuard(): DefaultTaxClassGuard
    {
        return Bootstrap::getObjectManager()->get(DefaultTaxClassGuard::class);
    }
}
