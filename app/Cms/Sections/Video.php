<?php

// A video with a cover picture (docs/content-model.md, "video"). Not used by the prepared content, but part of the
// gallery. A file wins over an address. Nothing loads before a visitor presses play, and YouTube plays from
// youtube-nocookie.com (App\Support\VideoPlayer). Template: resources/views/sections/video.blade.php.

use App\Cms\Field;
use App\Cms\Section;
use App\Support\VideoPlayer;

return Section::define('video', 'Video')
    ->help('A video with a cover picture. It loads when a visitor presses play.')
    ->fields([
        'title' => Field::text('Heading')->max(120)->required(),
        'video' => Field::file('Video')->accepts('video'),
        'embedUrl' => Field::text('Or a video on YouTube or Vimeo')->max(300)
            ->help('The address of the video. Used when no video is chosen above.')
            ->satisfies(fn (string $address) => VideoPlayer::for($address) !== null, 'Enter the address of a video on YouTube or Vimeo.'),
        'poster' => Field::picture('Cover picture')->help('Shown until a visitor presses play.'),
        'caption' => Field::text('Text below the video')->max(200),
    ])
    ->options([
        'background' => Field::lightBackground(),
        'anchor' => Field::anchor(),
    ])
    ->sample([
        'title' => 'A heading for this video',
        'caption' => 'One sentence about the video.',
    ]);
