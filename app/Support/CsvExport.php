<?php
namespace App\Support;
use Symfony\Component\HttpFoundation\StreamedResponse;
/** Xuất CSV UTF-8 BOM, chống formula injection. */
class CsvExport
{
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function() use ($headers,$rows){
            $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,$headers);
            foreach($rows as $row) fputcsv($out,array_map(fn($v)=>self::escape($v),$row));
            fclose($out);
        },$filename,['Content-Type'=>'text/csv; charset=UTF-8']);
    }
    public static function escape($value): string
    {
        $value=(string)($value??'');
        return $value!==''&&str_contains('=+-@',$value[0])?"'".$value:$value;
    }
}
