<?php declare(strict_types=1);
require __DIR__.'/../src/Domain/Eligibility/TimeWindow.php';
require __DIR__.'/../src/Domain/Experiment/VariantAssignment.php';
use BroWorldCampaignManager\Domain\Eligibility\TimeWindow;
use BroWorldCampaignManager\Domain\Experiment\VariantAssignment;
function check(bool $ok): void { if (!$ok) throw new RuntimeException('Assertion failed'); }
$start=new DateTimeImmutable('2026-12-20T08:00:00+01:00');
$end=$start->modify('+1 day');
check(!TimeWindow::contains($start,$end,$start->modify('-1 second')));
check(TimeWindow::contains($start,$end,$start));
check(!TimeWindow::contains($start,$end,$end));
check(TimeWindow::contains(null,null,$end));
$a=new VariantAssignment();
$v=[['key'=>'A','headline'=>'A','weight'=>50,'link'=>'//evil.example'],['key'=>'B','headline'=>'B','weight'=>50]];
check($a->choose($v,'campaign',null,'secret')['link']==='');
check($a->choose($v,'campaign','customer','secret')===$a->choose(array_reverse($v),'campaign','customer','secret'));
check($a->choose([['key'=>'bad','headline'=>'','weight'=>0]],'campaign',null,'secret')===null);
echo "7 domain checks passed\n";
