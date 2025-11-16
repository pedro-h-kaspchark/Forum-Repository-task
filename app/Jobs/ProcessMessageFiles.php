<?php

namespace App\Jobs;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessMessageFiles implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $messageId;
    public ?string $tmpImagePath;
    public ?string $tmpFilePath;

    public function __construct(int $messageId, ?string $tmpImagePath = null, ?string $tmpFilePath = null)
    {
        $this->messageId = $messageId;
        $this->tmpImagePath = $tmpImagePath;
        $this->tmpFilePath = $tmpFilePath;
    }

    public function handle(): void
    {
        $message = Message::find($this->messageId);
        if (!$message) {
            return;
        }

        $disk = Storage::disk('public');

        if ($this->tmpImagePath && Storage::exists($this->tmpImagePath)) {
            $ext = pathinfo($this->tmpImagePath, PATHINFO_EXTENSION);
            $final = 'messages/images/' . now()->format('Y/m/d') . '/' . uniqid() . '.' . $ext;
            $stream = Storage::readStream($this->tmpImagePath);
            $disk->put($final, $stream);
            if (is_resource($stream)) { fclose($stream); }
            Storage::delete($this->tmpImagePath);

            $message->image_path = $final;

        }

        if ($this->tmpFilePath && Storage::exists($this->tmpFilePath)) {
            $ext = pathinfo($this->tmpFilePath, PATHINFO_EXTENSION);
            $final = 'messages/files/' . now()->format('Y/m/d') . '/' . uniqid() . '.' . $ext;
            $stream = Storage::readStream($this->tmpFilePath);
            $disk->put($final, $stream);
            if (is_resource($stream)) { fclose($stream); }
            Storage::delete($this->tmpFilePath);

            $message->file_path = $final;
        }

        $message->upload_processing = false;
        $message->save();

        event(new \App\Events\MessageSent($message->fresh()->load('user')));
    }
}
