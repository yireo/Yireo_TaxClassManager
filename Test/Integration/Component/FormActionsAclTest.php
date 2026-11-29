<?php

declare(strict_types=1);

namespace Yireo\TaxClassManager\Test\Integration\Component;

use Magento\Framework\Acl\Builder as AclBuilder;
use Magento\Framework\Message\MessageInterface;
use Magento\Tax\Api\TaxClassManagementInterface;
use Magento\Tax\Model\ClassModel;
use Magento\Tax\Model\ResourceModel\TaxClass\CollectionFactory as TaxClassCollectionFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\TaxClassManager\Test\Integration\FixtureTrait\CreateTaxClass;
use Yireo\TaxClassManager\Test\Integration\FixtureTrait\DispatchLokiUpdate;

/**
 * Post form actions to the Loki Components endpoint, like the tax class form does
 */
#[DbIsolation(true)]
#[AppIsolation(true)]
#[AppArea('adminhtml')]
final class FormActionsAclTest extends AbstractBackendController
{
    use CreateTaxClass;
    use DispatchLokiUpdate;

    private const FORM_BLOCK = 'yireo-tax-class-manager.form';

    protected $uri = 'backend/loki_components/index/html';

    public function testAclHasAccess(): void
    {
        $this->markTestSkipped('Access is covered by the form action tests, which post a signed Loki payload');
    }

    public function testAclNoAccess(): void
    {
        $this->markTestSkipped('Access is covered by the form action tests, which post a signed Loki payload');
    }

    public function testDeleteActionDeletesTaxClass(): void
    {
        $taxClassId = (int)$this->createTaxClass()->getClassId();

        $this->dispatchFormAction($taxClassId, ['actions' => ['delete'], 'item' => ['class_id' => $taxClassId]]);

        $this->assertFalse($this->taxClassExists($taxClassId));
    }

    public function testDeleteActionRequiresDeletePermission(): void
    {
        $taxClassId = (int)$this->createTaxClass()->getClassId();
        $this->denyResource('Yireo_TaxClassManager::tax_class_delete');

        $this->dispatchFormAction($taxClassId, ['actions' => ['delete'], 'item' => ['class_id' => $taxClassId]]);

        $this->assertTrue($this->taxClassExists($taxClassId));
    }

    public function testDeleteActionRefusesDefaultTaxClass(): void
    {
        $taxClassId = (int)$this->createTaxClass(TaxClassManagementInterface::TYPE_PRODUCT)->getClassId();
        $this->setDefaultTaxClass('tax/classes/default_product_tax_class', $taxClassId);

        $this->dispatchFormAction($taxClassId, ['actions' => ['delete'], 'item' => ['class_id' => $taxClassId]]);

        $this->assertTrue($this->taxClassExists($taxClassId));
        $this->assertSame(
            [
                'You cannot delete this tax class because it is used in the tax configuration'
                . ' as a default tax class. Choose another default tax class first.',
            ],
            $this->getLokiMessages(MessageInterface::TYPE_ERROR)
        );
    }

    public function testSaveActionCreatesNewTaxClass(): void
    {
        $className = 'New Integration Tax Class ' . uniqid();

        $this->dispatchFormAction(
            0,
            [
                'actions' => ['save'],
                'item' => ['class_name' => $className, 'class_type' => TaxClassManagementInterface::TYPE_PRODUCT],
            ],
            false
        );

        $taxClasses = $this->getTaxClassesByName($className);
        $this->assertCount(1, $taxClasses);
        $this->assertSame(TaxClassManagementInterface::TYPE_PRODUCT, $taxClasses[0]->getClassType());
    }

    public function testSaveActionRefusesDuplicateName(): void
    {
        $taxClass = $this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER);

        $this->dispatchFormAction(
            0,
            [
                'actions' => ['save'],
                'item' => [
                    'class_name' => $taxClass->getClassName(),
                    'class_type' => TaxClassManagementInterface::TYPE_CUSTOMER,
                ],
            ],
            false
        );

        $this->assertCount(1, $this->getTaxClassesByName($taxClass->getClassName()));
        $this->assertNotEmpty($this->getLokiMessages(MessageInterface::TYPE_ERROR));
        $this->assertEmpty($this->getLokiMessages(MessageInterface::TYPE_SUCCESS));
    }

    public function testSaveActionRenamesTaxClass(): void
    {
        $taxClass = $this->createTaxClass();
        $taxClassId = (int)$taxClass->getClassId();

        $this->dispatchFormAction($taxClassId, [
            'actions' => ['save'],
            'item' => ['class_id' => $taxClassId, 'class_name' => 'Renamed ' . uniqid()],
        ]);

        $this->assertStringStartsWith('Renamed ', $this->loadFromDatabase($taxClassId)->getClassName());
    }

    public function testSaveActionRequiresSavePermission(): void
    {
        $taxClass = $this->createTaxClass();
        $taxClassId = (int)$taxClass->getClassId();
        $this->denyResource('Yireo_TaxClassManager::tax_class_save');

        $this->dispatchFormAction($taxClassId, [
            'actions' => ['save'],
            'item' => ['class_id' => $taxClassId, 'class_name' => 'Renamed ' . uniqid()],
        ]);

        $this->assertSame(
            $taxClass->getClassName(),
            $this->loadFromDatabase($taxClassId)->getClassName()
        );
    }

    public function testSaveActionDoesNotChangeClassType(): void
    {
        $taxClassId = (int)$this->createTaxClass(TaxClassManagementInterface::TYPE_CUSTOMER)->getClassId();

        $this->dispatchFormAction(
            $taxClassId,
            [
                'actions' => ['save'],
                'item' => [
                    'class_id' => $taxClassId,
                    'class_name' => 'Renamed ' . uniqid(),
                    'class_type' => TaxClassManagementInterface::TYPE_PRODUCT,
                ],
            ],
            false
        );

        $this->assertSame(
            TaxClassManagementInterface::TYPE_CUSTOMER,
            $this->loadFromDatabase($taxClassId)->getClassType()
        );
    }

    private function dispatchFormAction(int $taxClassId, array $update, bool $withEditHandle = true): void
    {
        $handles = ['default', 'tax_class_manager_taxclass_form'];
        if ($withEditHandle) {
            $handles[] = 'yireo_taxclassmanager_taxclass_form_edit';
        }

        $params = $taxClassId > 0 ? ['id' => $taxClassId] : [];
        $this->dispatchLokiUpdate(self::FORM_BLOCK, $handles, $update, $params);
    }

    /**
     * @return ClassModel[]
     */
    private function getTaxClassesByName(string $className): array
    {
        $collection = $this->_objectManager->get(TaxClassCollectionFactory::class)->create();
        $collection->addFieldToFilter('class_name', $className);

        return array_values($collection->getItems());
    }

    private function loadFromDatabase(int $taxClassId): ClassModel
    {
        return $this->_objectManager->create(ClassModel::class)->load($taxClassId);
    }

    private function denyResource(string $resource): void
    {
        $this->_objectManager->get(AclBuilder::class)->getAcl()->deny($this->_auth->getUser()->getRoles(), $resource);
    }
}
