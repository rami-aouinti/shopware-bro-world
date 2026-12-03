<?php declare(strict_types=1);
require __DIR__.'/../src/Domain/Campaign/LifecycleState.php';
require __DIR__.'/../src/Domain/Tracking/TrackingToken.php';
use BroWorldCampaignManager\Domain\Campaign\LifecycleState as S;
use BroWorldCampaignManager\Domain\Tracking\TrackingToken;
function check(bool $ok):void{if(!$ok)throw new RuntimeException('check failed');}
$n=new DateTimeImmutable('2026-12-04T00:00:00Z');
check(S::determine(false,null,null,$n)===S::Disabled);
check(S::determine(true,$n->modify('+1 second'),null,$n)===S::Scheduled);
check(S::determine(true,$n,null,$n)===S::Active);
check(S::determine(true,null,$n,$n)===S::Expired);
$t=new TrackingToken('test-secret');$token=$t->issue('campaign','A','channel','context',1000);
check($t->verify($token,'channel','context',1001)!==null);
check($t->verify($token,'other','context',1001)===null);
check($t->verify($token,'channel','other',1001)===null);
check($t->verify($token,'channel','context',1900)===null);
check($t->verify($token.'a','channel','context',1001)===null);
echo "9 operations checks passed\n";
