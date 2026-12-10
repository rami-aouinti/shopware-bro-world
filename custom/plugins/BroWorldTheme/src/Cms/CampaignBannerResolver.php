<?php
declare(strict_types=1);

namespace BroWorldTheme\Cms;

use Shopware\Core\Checkout\Promotion\PromotionDefinition;
use Shopware\Core\Checkout\Promotion\PromotionEntity;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\Framework\Uuid\Uuid;

final class CampaignBannerResolver extends AbstractCmsElementResolver
{
    public function getType(): string
    {
        return 'bw-campaign';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $collection = new CriteriaCollection();
        $id = $this->promotionId($slot);
        if (is_string($id) && Uuid::isValid($id)) {
            $criteria = new Criteria([$id]);
            $criteria->addAssociation('salesChannels');
            $collection->add($this->key($slot), PromotionDefinition::class, $criteria);
        }
        foreach (['mediaId', 'mobileMediaId'] as $field) {
            $mediaId = $this->mediaId($slot, $field);
            if ($mediaId !== null) {
                $collection->add($this->key($slot) . '_' . $field, MediaDefinition::class, new Criteria([$mediaId]));
            }
        }

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $id = $this->promotionId($slot);
        $linked = $id !== null && $id !== '';
        $visible = !$linked;
        if ($linked) {
            $resolverContext->getRequest()->attributes->set('_bw_promotion_banner', true);
            $promotion = is_string($id) && Uuid::isValid($id)
                ? $result->get($this->key($slot))?->getEntities()->get($id)
                : null;
            if ($promotion instanceof PromotionEntity) {
                $assigned = false;
                foreach ($promotion->getSalesChannels() ?? [] as $channel) {
                    if ($channel->getSalesChannelId() === $resolverContext->getSalesChannelContext()->getSalesChannelId()) {
                        $assigned = true;
                        break;
                    }
                }
                $visible = CampaignVisibility::allows($promotion->isActive(), $promotion->getValidFrom(), $promotion->getValidUntil(), $assigned, new \DateTimeImmutable('now'));
            }
        }
        // Never expose the promotion entity or its private codes through CMS data.
        $data = ['visible' => $visible, 'promotionLinked' => $linked];
        foreach (['mediaId', 'mobileMediaId'] as $field) {
            $mediaId = $this->mediaId($slot, $field);
            $media = $mediaId !== null ? $result->get($this->key($slot) . '_' . $field)?->getEntities()->get($mediaId) : null;
            if ($media instanceof MediaEntity && str_starts_with((string) $media->getMimeType(), 'image/')) {
                $data[$field] = $media;
            }
        }
        $slot->setData(new ArrayStruct($data, 'bw_campaign'));
    }

    private function mediaId(CmsSlotEntity $slot, string $field): ?string
    {
        $config = $slot->getFieldConfig()->get($field);
        $id = $config?->getSource() === 'static' ? $config->getValue() : null;

        return is_string($id) && Uuid::isValid($id) ? $id : null;
    }

    private function promotionId(CmsSlotEntity $slot): mixed
    {
        $config = $slot->getFieldConfig()->get('promotionId');
        return $config === null ? null : ($config->getSource() === 'static' ? $config->getValue() : false);
    }

    private function key(CmsSlotEntity $slot): string
    {
        return 'bw_campaign_' . $slot->getUniqueIdentifier();
    }
}
