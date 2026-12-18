<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Team;
use App\Http\Requests\TargetRequest;

class TargetController extends Controller
{
    
    public function index()
    {
        $user = auth()->user();
        $teamIds = $user->teams->pluck('id');
        $targets = Target::whereIn('team_id', $teamIds)->with('team')->get();

        return view('target.index', compact('targets'));
    }

    public function create()
    {
        $user=auth()->user();
        $teams=$user->teams;
    }

    public function store(TargetRequest $request)
    {
        $data = $request->validated();

        Target::create([
            'team_id'->$data('team_id'),
            'name'->$data('name'),
            'type'->$data('type'),
            'url'->$data('url'),
            'method'->$data('method'),
            'interval_seconds'->$data('interval_seconds')
        ]);

        return redirect()->route('targets.index')->with('success', 'Цель успешно создана!');
    }

    public function show(Target $target)
    {
        $target->load(['checks'=>function($q){
            $q->latest()->limit(50);
        }, 'cerfificates', 'schemaDrift']);

        return view('targets.show', compact('target'));
    }

    public function edit(Target $target)
    {
        $user = auth()->user();
        $teams = $user->teams;
    }

    public function update(TargetRequest $request, Target $target)
    {
        $data = $request->validated();
        $target->update($data);
        return redirect()->route('targets.index')->with('success', 'Цель успешно обновилась!');
    }

    public function destroy(Target $target)
    {
        $target->delete();
        return redirect()->route('targets.index')->with('success', 'Цель успещно удалена!');
    }
}
