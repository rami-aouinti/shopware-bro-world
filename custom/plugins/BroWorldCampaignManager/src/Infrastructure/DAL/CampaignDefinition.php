<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\DAL;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Field\{IdField,StringField,BoolField,IntField,DateTimeField,FkField,JsonField,ManyToOneAssociationField};
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\{PrimaryKey,Required,ApiAware};
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerGroup\CustomerGroupDefinition;
use Shopware\Core\Checkout\Promotion\PromotionDefinition;
use Shopware\Core\Content\Rule\RuleDefinition;

final class CampaignDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'bw_campaign';
    public function getEntityName(): string { return self::ENTITY_NAME; }
    public function getEntityClass(): string { return CampaignEntity::class; }
    public function getCollectionClass(): string { return CampaignCollection::class; }
    protected function defineFields(): FieldCollection
    {
        $fields = [
            (new IdField('id','id'))->addFlags(new PrimaryKey(),new Required()),
            (new StringField('name','name'))->addFlags(new Required()),
            (new StringField('placement','placement',64))->addFlags(new Required()),
            (new BoolField('active','active'))->addFlags(new Required()),
            (new IntField('priority','priority'))->addFlags(new Required()),
            new DateTimeField('starts_at','startsAt'),
            new DateTimeField('ends_at','endsAt'),
            (new FkField('sales_channel_id','salesChannelId',SalesChannelDefinition::class))->addFlags(new Required()),
            new FkField('customer_group_id','customerGroupId',CustomerGroupDefinition::class),
            new FkField('rule_id','ruleId',RuleDefinition::class),
            new FkField('promotion_id','promotionId',PromotionDefinition::class),
            (new JsonField('product_ids','productIds'))->addFlags(new Required()),
            (new IntField('minimum_stock','minimumStock',0,1000000))->addFlags(new Required()),
            new IntField('daily_cap','dailyCap',0,1000),
            (new JsonField('variants','variants'))->addFlags(new Required()),
            new ManyToOneAssociationField('promotion','promotion_id',PromotionDefinition::class,'id',false),
        ];
        foreach ($fields as $field) { $field->addFlags(new ApiAware(AdminApiSource::class)); }
        return new FieldCollection($fields);
    }
}
