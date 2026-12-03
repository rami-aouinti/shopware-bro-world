<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\SyncEntry;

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
use BroWorldErpConnector\Core\Content\StockRecord\StockRecordDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;

final class SyncEntryDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'bw_erp_sync_entry';

    public function getEntityName(): string { return self::ENTITY_NAME; }
    public function getEntityClass(): string { return SyncEntryEntity::class; }
    public function getCollectionClass(): string { return SyncEntryCollection::class; }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new StringField('sku', 'sku', 64))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new IntField('revision', 'revision', 0, 2147483647))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new IntField('quantity', 'quantity', 0, 1000000))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new StringField('outcome', 'outcome', 24))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new FkField('stock_record_id', 'stockRecordId', StockRecordDefinition::class))->addFlags(new Required(), new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
            (new ManyToOneAssociationField('stockRecord', 'stock_record_id', StockRecordDefinition::class, 'id', false))->addFlags(new ApiAware(AdminApiSource::class), new WriteProtected(Context::SYSTEM_SCOPE)),
        ]);
    }
}
