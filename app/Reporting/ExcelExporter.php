<?php
declare(strict_types=1);
namespace App\Reporting;
final class ExcelExporter {
    private static function safeCell(mixed $value): string {
        $value=(string)$value;
        // Empêche l'exécution de formules provenant de données saisies/importées.
        if ($value!=='' && preg_match('/^[\s\x00-\x1F]*[=+@-]/u',$value)) $value="'".$value;
        return $value;
    }
    private static function filename(string $name,string $extension): string {
        $safe=preg_replace('/[^A-Za-z0-9_-]/','_', $name) ?: 'export';
        return $safe.'.'.$extension;
    }
    public static function send(array $rows,string $filename,array $headers): never {
        if(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)){
            $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet(); $sheet=$book->getActiveSheet();
            $all=[$headers]; foreach($rows as $row)$all[]=array_values($row);
            foreach($all as $r=>$values){ foreach(array_values($values) as $c=>$value){ $coordinate=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c+1).($r+1); $sheet->setCellValueExplicit($coordinate,self::safeCell($value),\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING); }}
            $sheet->getStyle('1:1')->getFont()->setBold(true); foreach(range(1,max(1,count($headers))) as $col)$sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); header('Content-Disposition: attachment; filename="'.self::filename($filename,'xlsx').'"');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output'); exit;
        }
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="'.self::filename($filename,'csv').'"');
        $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,array_map([self::class,'safeCell'],$headers),';');
        foreach($rows as $row) fputcsv($out,array_map([self::class,'safeCell'],array_values($row)),';'); fclose($out); exit;
    }
    public static function sendGrouped(array $groups,string $filename,array $headers): never {
        if(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)){
            $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet(); $first=true;
            foreach($groups as $name=>$rows){$sheet=$first?$book->getActiveSheet():$book->createSheet();$first=false;$title=substr(preg_replace('/[^A-Za-z0-9 _-]/','',(string)$name)?:'Filiere',0,31);$sheet->setTitle($title);
                $all=[$headers];foreach($rows as $row)$all[]=array_values($row);
                foreach($all as $r=>$values){foreach(array_values($values) as $c=>$value){$coordinate=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c+1).($r+1);$sheet->setCellValueExplicit($coordinate,self::safeCell($value),\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);}}
                $sheet->getStyle('1:1')->getFont()->setBold(true);foreach(range(1,max(1,count($headers))) as $col)$sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="'.self::filename($filename,'xlsx').'"');(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');exit;
        }
        $flat=[];foreach($groups as $name=>$rows)foreach($rows as $row)$flat[]=array_merge([$name],array_values($row));self::send($flat,$filename,['Filière',...$headers]);
    }
}
