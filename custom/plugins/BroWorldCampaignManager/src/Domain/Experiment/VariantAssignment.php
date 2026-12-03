<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Domain\Experiment;
final class VariantAssignment
{
    /** Invalid variants are ignored; stable order by key; anonymous callers receive the first variant. */
    public function choose(array $variants, string $campaignId, ?string $subject, string $secret): ?array
    {
        $valid = [];
        foreach (array_slice($variants, 0, 10) as $variant) {
            if (!is_array($variant) || !is_string($variant['key'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{1,32}$/D', $variant['key'])
                || !is_string($variant['headline'] ?? null) || trim($variant['headline']) === ''
                || !is_int($variant['weight'] ?? null) || $variant['weight'] < 1 || $variant['weight'] > 10000) { continue; }
            $link = $variant['link'] ?? '';
            $valid[$variant['key']] = ['key'=>$variant['key'],'headline'=>mb_substr($variant['headline'],0,200),
                'description'=>is_string($variant['description'] ?? null) ? mb_substr($variant['description'],0,1000) : '',
                'link'=>is_string($link) && preg_match('~^/(?!/)[a-zA-Z0-9/_-]*$~D',$link) ? $link : '',
                'weight'=>$variant['weight']];
        }
        if (!$valid) { return null; }
        ksort($valid);
        $bucket = $subject === null ? 0 : hexdec(substr(hash_hmac('sha256',$campaignId.':'.$subject,$secret),0,8)) % array_sum(array_column($valid,'weight'));
        foreach ($valid as $variant) {
            $bucket -= $variant['weight'];
            if ($bucket < 0) { unset($variant['weight']); return $variant; }
        }
        return null;
    }
}
