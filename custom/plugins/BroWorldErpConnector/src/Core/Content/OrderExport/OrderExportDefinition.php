<?php declare(strict_types=1);
namespace BroWorldErpConnector\Core\Content\OrderExport;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\{IdField,StringField,IntField,DateTimeField,JsonField};
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\{PrimaryKey,Required,ApiAware,WriteProtected};
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Context;
final class OrderExportDefinition extends EntityDefinition {
    public function getEntityName(): string { return 'bw_erp_order_export'; }
    public function getEntityClass(): string { return OrderExportEntity::class; }
    public function getCollectionClass(): string { return OrderExportCollection::class; }
    protected function defineFields(): FieldCollection {
        $fields = [
            (new IdField('id','id'))->addFlags(new PrimaryKey(),new Required()),
            (new IdField('order_id','orderId'))->addFlags(new Required()),
            (new StringField('status','status',24))->addFlags(new Required()),
            (new IntField('attempts','attempts',0))->addFlags(new Required()),
            (new DateTimeField('available_at','availableAt'))->addFlags(new Required()),
            new StringField('last_error','lastError',100),
        ];
        foreach ($fields as $field) { $field->addFlags(new ApiAware(AdminApiSource::class),new WriteProtected(Context::SYSTEM_SCOPE)); }
        $fields[] = (new JsonField('payload','payload'))->addFlags(new WriteProtected(Context::SYSTEM_SCOPE));
        $fields[] = (new StringField('lease_token','leaseToken',32))->addFlags(new WriteProtected(Context::SYSTEM_SCOPE));
        return new FieldCollection($fields);
    }
}
