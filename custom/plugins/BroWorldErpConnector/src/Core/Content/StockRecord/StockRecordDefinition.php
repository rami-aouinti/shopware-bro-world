<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\StockRecord;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\WriteProtected;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
use BroWorldErpConnector\Core\Content\SyncEntry\SyncEntryDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;

final class StockRecordDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'bw_erp_stock_record';

    public function getEntityName(): string { return self::ENTITY_NAME; }
    public function getEntityClass(): string { return StockRecordEntity::class; }
    public function getCollectionClass(): string { return StockRecordCollection::class; }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new StringField('sku', 'sku', 64))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new IntField('revision', 'revision', 0, 2147483647))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new IntField('quantity', 'quantity', 0, 1000000))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new OneToManyAssociationField('entries', SyncEntryDefinition::class, 'stock_record_id'))->addFlags(new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
        ]);
    }
}
