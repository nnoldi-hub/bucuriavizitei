<?php

namespace App\Http\Controllers;

use App\Services\PublisherList;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Lista de vestitori: tipărire / PDF, Excel, CSV. Doar pentru cei autentificați în aplicație. */
class PublisherListController extends Controller
{
    protected function guard(): void
    {
        abort_unless(auth()->check() && auth()->user()->canAccessPanel(filament()->getPanel('admin')), 403);
    }

    protected function filename(array $o, string $ext): string
    {
        return \Illuminate\Support\Str::slug($o['title'] ?? 'lista').'-'.now()->format('Y-m-d').'.'.$ext;
    }

    public function print(Request $request, PublisherList $list)
    {
        if (! auth()->check()) {
            return redirect('/admin/login');
        }
        $this->guard();

        return view('lista.print', ['l' => $list->build($request->query())]);
    }

    public function xlsx(Request $request, PublisherList $list)
    {
        $this->guard();
        $l = $list->build($request->query());

        return response()->streamDownload(function () use ($l) {
            $writer = new XlsxWriter;
            $writer->openToFile('php://output');
            $bold = (new Style)->setFontBold();

            $writer->addRow(Row::fromValues([$l['options']['title'].' – '.config('vizite.congregation')], $bold));
            $writer->addRow(Row::fromValues(['Generat '.now()->format('d.m.Y').' · '.$l['count'].' persoane · Uz intern']));
            $writer->addRow(Row::fromValues([]));

            foreach ($l['sections'] as $section) {
                if ($section['title']) {
                    $writer->addRow(Row::fromValues([$section['title'].' ('.count($section['rows']).')'], $bold));
                }
                $writer->addRow(Row::fromValues(array_merge($l['options']['numbered'] ? ['Nr.'] : [], array_values($l['headers'])), $bold));
                foreach ($section['rows'] as $i => $row) {
                    $writer->addRow(Row::fromValues(array_merge($l['options']['numbered'] ? [$i + 1] : [], array_values($row))));
                }
                $writer->addRow(Row::fromValues([]));
            }
            $writer->close();
        }, $this->filename($l['options'], 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function csv(Request $request, PublisherList $list)
    {
        $this->guard();
        $l = $list->build($request->query());

        return response()->streamDownload(function () use ($l) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // ca Excel să afișeze corect diacriticele
            $headers = array_values($l['headers']);
            $split = $l['sections']->count() > 1;
            fputcsv($out, array_merge($l['options']['numbered'] ? ['Nr.'] : [], $split ? ['Secțiune'] : [], $headers), ';');
            $n = 0;
            foreach ($l['sections'] as $section) {
                foreach ($section['rows'] as $row) {
                    fputcsv($out, array_merge($l['options']['numbered'] ? [++$n] : [], $split ? [$section['title']] : [], array_values($row)), ';');
                }
            }
            fclose($out);
        }, $this->filename($l['options'], 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
