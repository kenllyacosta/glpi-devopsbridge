<?php

// SPDX-License-Identifier: GPL-3.0-or-later
// Run only inside the bounded, networkless, read-only catalog sandbox. Upstream files are unmodified.
if (PHP_SAPI !== 'cli' || getenv('DEVOPSBRIDGE_CATALOG_QA') !== 'YES' || getenv('HOME') !== '/scratch') exit(2);
require '/input/upstream/ErrorResponse.php';
require '/input/upstream/InvalidXML.php';
require '/input/upstream/ValidableXMLPluginDescription.php';
require '/input/setup.php';
$checks=0;
$check=static function(bool $ok)use(&$checks):void{if(!$ok)throw new RuntimeException('Catalog structure invariant failed.');++$checks;};
$parse=static function(string $text):API\Core\ValidableXMLPluginDescription{
 if(strlen($text)>65536||str_contains($text,"\0")||preg_match('//u',$text)!==1||preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i',$text))
  throw new RuntimeException('Unsafe catalog document.');
 return new API\Core\ValidableXMLPluginDescription($text,true);
};
$xml=file_get_contents('/input/devopsbridge.xml');$validator=$parse($xml);$check($validator->validate());
$root=$validator->contents;$check($root->getName()==='root');
$info=plugin_version_devopsbridge();$check((string)$root->name===$info['name']&&(string)$root->key==='devopsbridge');
$check((string)$root->versions->version->num===$info['version']);
$check((string)$root->versions->version->compatibility==='>='.$info['requirements']['glpi']['min'].' <'.$info['requirements']['glpi']['max']);
$check((string)$root->license==='GPL-3.0-or-later'&&(string)$root->state==='stable');
$expected='https://github.com/kenllyacosta/glpi-devopsbridge/releases/download/v'.$info['version'].'/glpi-devopsbridge-'.$info['version'].'.tar.gz';
$check((string)$root->versions->version->download_url===$expected);
foreach(['homepage','download','issues','readme','changelog','logo']as$field){
 $url=(string)$root->$field;$parts=parse_url($url);
 $check(($parts['scheme']??'')==='https'&&in_array($parts['host']??'',['github.com','raw.githubusercontent.com'],true)&&!isset($parts['user']));
}
$check(count($root->screenshots->screenshot)===3&&count($root->langs->lang)===3);
$sample=$parse(file_get_contents('/input/example.xml'));$check($sample->validate());
foreach(['tags','versions','homepage','download']as$field){
 $bad=preg_replace('~<'.$field.'>.*?</'.$field.'>~s','',$xml);
 $check(!$parse($bad)->validate());
}
$bad=str_replace('<num>'.$info['version'].'</num>','<unrecognized>'.$info['version'].'</unrecognized>',$xml);
$check(!$parse($bad)->validate());
try{$parse('<!DOCTYPE root [<!ENTITY x SYSTEM "file:///etc/passwd">]><root/>');throw new LogicException('DTD accepted');}
catch(RuntimeException){$check(true);}
echo "PASS: $checks catalog parser, required-field, version/compatibility, URL-shape, accepted-example and negative checks.\n";
echo "NOT QUALIFIED: public URL reachability, name reservation, live catalog acceptance and Marketplace approval. No network calls.\n";
