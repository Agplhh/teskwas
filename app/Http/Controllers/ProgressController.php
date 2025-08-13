<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ProgressController extends Controller
{
    private const BOBOT = [
        'ww' => 0.75,
        'finishing' => 0.20,
        'packing' => 0.05
    ];

    public function index()
    {
        $items = [
            ['name' => 'Talenan Kayu',       'order' => 500, 'ww' => 300, 'finishing' => 0, 'packing' => 0],
            ['name' => 'Sutil Kayu',         'order' => 400, 'ww' => 100, 'finishing' => 0, 'packing' => 0],
            ['name' => 'Sendok Makan Kayu',  'order' => 200, 'ww' => 0,   'finishing' => 0, 'packing' => 0],
        ];

        return view('progress', compact('items'));
    }

    public function calculate(Request $request)
    {
        $items = $request->input('items', []);

        $results = $this->calculateProgress($items);

        return response()->json($results);
    }

    private function calculateProgress(array $items): array
    {
        $perItem = [];
        $totalOrder = 0;
        $totalPoints = 0;
        $warnings = [];

        foreach ($items as $idx => $item) {
            $name = $item['name'] ?? 'Item ' . ($idx + 1);
            $order = max(0, (int)($item['order'] ?? 0));
            $ww = max(0, (int)($item['ww'] ?? 0));
            $fin = max(0, (int)($item['finishing'] ?? 0));
            $pack = max(0, (int)($item['packing'] ?? 0));

            if ($ww > $order) {
                $warnings[] = "$name: Tahap WW melebihi jumlah order ($order).";
            }
            if ($fin > $order) {
                $warnings[] = "$name: Tahap Finishing melebihi jumlah order ($order).";
            }
            if ($pack > $order) {
                $warnings[] = "$name: Tahap Packing melebihi jumlah order ($order).";
            }

            $percent = (
                ($ww / $order) * self::BOBOT['ww'] +
                ($fin / $order) * self::BOBOT['finishing'] +
                ($pack / $order) * self::BOBOT['packing']
            ) * 100;

            $perItem[] = [
                'name' => $name,
                'order' => $order,
                'ww' => $ww,
                'finishing' => $fin,
                'packing' => $pack,
                'percent' => round($percent, 2)
            ];

            $totalOrder += $order;
            $totalPoints += ($percent / 100) * $order;
        }

        $overall = $totalOrder > 0 ? round(($totalPoints / $totalOrder) * 100, 2) : 0;

        return [
            'items' => $perItem,
            'overall' => $overall,
            'warnings' => $warnings
        ];
    }

}
