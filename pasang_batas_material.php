<?php
/** Patcher terbatas untuk PROVESTA, aman terhadap perubahan desain Blade. */
$root = __DIR__;
$paths = [
 'controller' => $root.'/app/Http/Controllers/ProvestaMaterialUiController.php',
 'create' => $root.'/resources/views/provesta/materials/index.blade.php',
 'edit' => $root.'/resources/views/provesta/materials/edit.blade.php',
];
foreach ($paths as $which => $path) {
 if (!is_file($path)) {fwrite(STDERR, "GAGAL: File $which tidak ditemukan: $path\n"); exit(1);}
}
$orig = array_map('file_get_contents', $paths);
$edited = $orig;
// Mengganti masing-masing aturan tepat dua kali: store dan update.
$rules = [
 'name' => "'name' => ['required', 'string', 'min:3', 'max:255']",
 'unit_name' => "'unit_name' => ['required', 'string', 'min:1', 'max:30']",
 'reference_price' => "'reference_price' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99', 'decimal:0,2']",
];
foreach ($rules as $field => $replacement) {
 $pattern = '~[\'\"]'.preg_quote($field, '~').'[\'\"]\s*=>\s*\[(?:[^\[\]]|\[[^\[\]]*\])*\]~';
 $count = 0;
 $edited['controller'] = preg_replace_callback($pattern, function($m) use (&$count, $replacement) { $count++; return $replacement; }, $edited['controller']);
 if ($count !== 2) {fwrite(STDERR, "GAGAL: Aturan $field ditemukan $count kali (seharusnya 2). Tidak ada file diubah.\n"); exit(1);}
}
// Memodifikasi atribut INPUT tanpa menimpa HTML lain. Menghindari merusak layout baru.
$attributeSet = [
 'name' => ['required'=>true, 'minlength'=>'3', 'maxlength'=>'255'],
 'unit_name' => ['required'=>true, 'minlength'=>'1', 'maxlength'=>'30'],
 'reference_price' => ['type'=>'number', 'required'=>true, 'min'=>'0.01', 'max'=>'99999999999999.99', 'step'=>'0.01'],
];
foreach (['create','edit'] as $slot) {
 foreach ($attributeSet as $field=>$attributes) {
  $count=0;
  $html=$edited[$slot];
  $matches=[];
  preg_match_all('~<input\\b~i',$html,$matches,PREG_OFFSET_CAPTURE);
  $spans=[];
  foreach($matches[0] as $startMatch){
    $start=$startMatch[1];
    $quote=null;$end=null;
    for($j=$start;$j<strlen($html);$j++){
      $ch=$html[$j];
      if($quote!==null){if($ch===$quote){$quote=null;} continue;}
      if($ch==='"'||$ch==="'"){$quote=$ch;continue;}
      if($ch==='>'){$end=$j+1;break;}
    }
    if($end===null)continue;
    $tag=substr($html,$start,$end-$start);
    if(!preg_match("~\\bname\\s*=\\s*['\"]".preg_quote($field,'~')."['\"]~i",$tag))continue;
    $count++;
    foreach($attributes as $attr=>$val){
      $regex="~\\s+".preg_quote($attr,"~")."(?:\\s*=\\s*(?:\"[^\"]*\"|'[^']*'|[^\\s>]+))?(?=\\s|/?>)~i";
      $tag=preg_replace($regex, '', $tag);
      $addition=($val===true ? ' '.$attr : ' '.$attr.'="'.$val.'"');
      $tag=preg_replace('~\\s*/?>$~', $addition.'>', $tag,1);
    }
    $spans[]=[$start,$end,$tag];
  }
  foreach(array_reverse($spans) as [$start,$end,$tag]){
    $html=substr_replace($html,$tag,$start,$end-$start);
  }
  $edited[$slot]=$html;
  if($count!==1){fwrite(STDERR,"GAGAL: Form $slot field $field ditemukan $count kali (seharusnya 1). Tidak ada file diubah.\n");exit(1);}
 }
}
// Hindari nilai awal 0 yang memicu browser dianggap tidak valid secara langsung.
$edited['create']=preg_replace("~old\(\s*['\"]reference_price['\"]\s*,\s*['\"]0['\"]\s*\)~", "old('reference_price')", $edited['create']);
// Simpan file lama ke backup terpisah sebelum setiap penulisan.
$dir=$root.'/backup_validasi_material_'.date('Ymd_His');
if(!mkdir($dir,0755,true)){fwrite(STDERR,"GAGAL membuat backup\n");exit(1);}
foreach($paths as $slot=>$path){
 if(file_put_contents($dir.'/'.$slot.'.'.basename($path),$orig[$slot])===false){fwrite(STDERR,"GAGAL membuat backup $slot\n");exit(1);}
}
foreach($paths as $slot=>$path){
 if(file_put_contents($path,$edited[$slot])===false){fwrite(STDERR,"GAGAL menulis $slot, pulihkan dari $dir\n");exit(1);}
 echo "OK: ".str_replace($root.'/','',$path)."\n";
}
echo "SELESAI. Backup: $dir\n";
