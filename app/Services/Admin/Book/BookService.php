<?php

namespace App\Services\Admin\Book;
use App\Models\Book;
use App\Models\Section;
use App\Constants\Constants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Api\Admin\Book\StoreBookRequest;
use App\Http\Requests\Api\Admin\Book\UpdateBookRequest;
use Illuminate\Support\Facades\File;


class BookService
{
    public function store(Section &$parentSection, array $data): Book
    {
        if ($parentSection->type != Constants::SECTION_TYPE_BOOK_SECTION) {
            throw new \Exception('type error');
        }

        try {
            $data['image'] = $image = request()->file('image')->storePublicly('books/images', 'public');
            // $data['file'] = uniqid() . '.pdf';

            // $data['file'] = $file = request()->file('file')->storePublicly('books/files' , 'public') ;

            $book = Book::create($data);

            $book->sections()->attach($parentSection);

            return $book;
        } catch (\Throwable $th) {
            // if(Storage::disk('public')->exists($image)){
            //     Storage::disk('public')->delete($image) ;
            // }
            // if(Storage::disk('public')->exists($file)){
            //     Storage::disk('public')->delete($file) ;
            // }
            throw $th;
        }
    }
    public function storeTransaction(Section &$parentSection, StoreBookRequest &$request): Book
    {
        return DB::transaction(function () use (&$parentSection, &$request) {
            return $this->store($parentSection, $request->validated());
        });
    }
    public function update(Section &$parentSection, Book &$book, array $data): ?bool
    {
        if ($parentSection->type != Constants::SECTION_TYPE_BOOK_SECTION) {
            throw new \Exception('type error');
        }

        try {
            $image = $file = null;

            if (request()->has('image'))
                $data['image'] = $image = request()->file('image')->storePublicly('books/images', 'public');


            if ($data['name'] == "undefined")
                $data['name'] = $book->name;
            if ($data['description'] == "undefined")
                $data['description'] = $book->description;

            if (request()->has('chunk')) {
                $chunk = $data['chunk'];
                $chunkIndex = $data['chunk_index'];
                $totalChunks = $data['total_chunks'];

                $publicPath = storage_path('app/public');
                $storePath = "books/files";
                $tempDir = "{$publicPath}/{$storePath}/temp/temp_{$book->id}";
                $bookPath = "{$publicPath}/$storePath";


                if (!file_exists($tempDir)) {
                    mkdir($tempDir, 0777, true);
                }

                $chunk->move($tempDir, $chunkIndex);

                if (count(scandir($tempDir)) - 2 == $totalChunks) {


                    if (!File::exists($bookPath)) {
                        File::makeDirectory($bookPath, 0755, true);
                    }


                    if ($book->file) {
                        $data['file'] = $book->file;
                    } else {
                        $filename = uniqid();
                        $data['file'] = "{$storePath}/{$filename}.pdf";

                    }

                    $finalFile = fopen("{$publicPath}/{$data['file']}", 'w');

                    for ($i = 0; $i < $totalChunks; $i++) {

                        $chunkData = file_get_contents($tempDir . '/' . $i);
                        fwrite($finalFile, $chunkData);
                    }

                    fclose($finalFile);

                    array_map('unlink', glob("$tempDir/*.*"));
                    File::deleteDirectory($tempDir);

                    clearBunnyUrl("https://salamatstorage.b-cdn.net/storage/{$storePath}");
                    return $book->update($data);
                } else {

                    return true;

                }
            } else {
                return $book->update($data);

            }

        } catch (\Throwable $th) {
            if ($image != null and Storage::disk('public')->exists($image)) {
                Storage::disk('public')->delete($image);
            }
            if ($file != null and Storage::disk('public')->exists($file)) {
                Storage::disk('public')->delete($file);
            }
            throw $th;
        }
    }
    public function updateTransaction(Section &$parentSection, Book &$book, UpdateBookRequest &$request)
    {
        return DB::transaction(function () use (&$parentSection, &$book, &$request) {

            return $this->update($parentSection, $book, $request->validated());
        });
    }

    public function delete(Book $book, $force = false): ?bool
    {
        if ($force) {
            return $book->forceDelete();
        }
        return $book->deleteOrFail();
    }
}
