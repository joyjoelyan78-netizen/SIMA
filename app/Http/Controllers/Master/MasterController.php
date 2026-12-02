<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Kerangka CRUD master data berbasis konfigurasi.
 * Subclass cukup mendefinisikan model(), cfg(), rules(), dan (opsional) persist()/remove().
 * Seluruh route master berada di dalam middleware role:admin.
 */
abstract class MasterController extends Controller
{
    abstract protected function model(): string;

    /** @return array{title:string,slug:string,columns:array,fields:array,search?:array,filters?:array,with?:array,guards?:array,order?:array} */
    abstract protected function cfg(): array;

    abstract protected function rules(?Model $item): array;

    /** Field bertipe checkbox dipastikan terkirim sebagai boolean. */
    protected function prepare(Request $request): void
    {
        foreach ($this->cfg()['fields'] as $f) {
            if (($f['type'] ?? 'text') === 'checkbox') {
                $request->merge([$f['name'] => $request->boolean($f['name'])]);
            }
        }
    }

    /** Validasi tambahan yang membutuhkan konteks (mis. bentrok jadwal). */
    protected function extraValidate(array $data, ?Model $item): void {}

    protected function persist(array $data, ?Model $item): Model
    {
        if ($item) {
            $item->update($data);

            return $item;
        }

        return $this->model()::create($data);
    }

    protected function remove(Model $item): void
    {
        $item->delete();
    }

    /** Daftar penghalang penghapusan (data masih dipakai). */
    protected function blockers(Model $item): array
    {
        $out = [];
        foreach ($this->cfg()['guards'] ?? [] as $relation => $label) {
            $n = $item->{$relation}()->count();
            if ($n > 0) {
                $out[] = "{$label} ({$n})";
            }
        }

        return $out;
    }

    protected function describe(Model $item): string
    {
        return (string) ($item->name ?? $item->getKey());
    }

    public function index(Request $request): View
    {
        $cfg = $this->cfg();
        $q = $this->model()::query()->with($cfg['with'] ?? []);

        if (($s = trim((string) $request->query('q'))) !== '') {
            $q->where(function ($w) use ($cfg, $s) {
                foreach ($cfg['search'] ?? [] as $col) {
                    $w->orWhere($col, 'like', '%'.$s.'%');
                }
                foreach ($cfg['search_rel'] ?? [] as $rel => $cols) {
                    $w->orWhereHas($rel, function ($r) use ($cols, $s) {
                        $r->where(function ($x) use ($cols, $s) {
                            foreach ($cols as $c) {
                                $x->orWhere($c, 'like', '%'.$s.'%');
                            }
                        });
                    });
                }
            });
        }
        foreach ($cfg['filters'] ?? [] as $name => $f) {
            $v = $request->query($name);
            if ($v !== null && $v !== '') {
                isset($f['apply']) ? $f['apply']($q, $v) : $q->where($name, $v);
            }
        }
        foreach ($cfg['order'] ?? [['id', 'desc']] as [$col, $dir]) {
            $q->orderBy($col, $dir);
        }

        return view('master.index', ['cfg' => $cfg, 'items' => $q->paginate(15)->withQueryString()]);
    }

    public function create(): View
    {
        return view('master.form', ['cfg' => $this->cfg(), 'item' => new ($this->model()), 'mode' => 'create']);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->prepare($request);
        $data = $request->validate($this->rules(null));
        $this->extraValidate($data, null);
        $item = DB::transaction(fn () => $this->persist($data, null));
        ActivityLogger::log('tambah', $this->cfg()['slug'], 'Menambah '.$this->cfg()['title'].': '.$this->describe($item), $item);

        return redirect()->route('master.'.$this->cfg()['slug'].'.index')->with('success', $this->cfg()['title'].' berhasil ditambahkan.');
    }

    public function show(string $id): View
    {
        $item = $this->model()::findOrFail($id);

        return view('master.show', ['cfg' => $this->cfg(), 'item' => $item]);
    }

    public function edit(string $id): View
    {
        $item = $this->model()::findOrFail($id);

        return view('master.form', ['cfg' => $this->cfg(), 'item' => $item, 'mode' => 'edit']);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $item = $this->model()::findOrFail($id);
        $this->prepare($request);
        $data = $request->validate($this->rules($item));
        $this->extraValidate($data, $item);
        DB::transaction(fn () => $this->persist($data, $item));
        ActivityLogger::log('ubah', $this->cfg()['slug'], 'Mengubah '.$this->cfg()['title'].': '.$this->describe($item), $item);

        return redirect()->route('master.'.$this->cfg()['slug'].'.index')->with('success', $this->cfg()['title'].' berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $item = $this->model()::findOrFail($id);
        if ($blockers = $this->blockers($item)) {
            return back()->with('error', 'Data tidak dapat dihapus karena masih dipakai oleh: '.implode(', ', $blockers).'.');
        }
        try {
            $desc = $this->describe($item);
            DB::transaction(fn () => $this->remove($item));
        } catch (QueryException $e) {
            return back()->with('error', 'Data masih terhubung dengan data lain sehingga tidak dapat dihapus.');
        }
        ActivityLogger::log('hapus', $this->cfg()['slug'], 'Menghapus '.$this->cfg()['title'].': '.$desc);

        return redirect()->route('master.'.$this->cfg()['slug'].'.index')->with('success', $this->cfg()['title'].' berhasil dihapus.');
    }
}
