/**
 * Sermon video helper for the admin form.
 *
 * Choosing an uploaded video fills the duration field from its metadata and
 * grabs a poster frame with a canvas, so the player does not open black and the
 * sermon listing has a thumbnail. The frame is written into the ordinary
 * `video_poster` file input, so the admin can replace it with their own image
 * (or just pick one when the browser cannot decode the video).
 *
 * No frame is ever required: every failure leaves the fields as they were.
 */
(function () {
  var form = document.querySelector('form.com-mail');
  if (!form) return;
  var videoInput = form.querySelector('input[name="video_file"]');
  var posterInput = form.querySelector('input[name="video_poster"]');
  var durationInput = form.querySelector('input[name="duration"]');
  var status = document.getElementById('sermonMediaStatus');
  if (!videoInput || !posterInput || !durationInput) return;

  var posterChosen = false;
  posterInput.addEventListener('change', function () {
    posterChosen = !!posterInput.files.length;
  });

  function say(text) {
    if (status) status.textContent = text;
  }

  function clock(seconds) {
    seconds = Math.max(0, Math.round(seconds));
    var h = Math.floor(seconds / 3600);
    var m = Math.floor((seconds % 3600) / 60);
    var s = seconds % 60;
    return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }

  videoInput.addEventListener('change', function () {
    var file = videoInput.files && videoInput.files[0];
    if (!file) return;

    var objectUrl = URL.createObjectURL(file);
    var video = document.createElement('video');
    var settled = false;
    var timer = setTimeout(function () {
      finish('Could not read this video in the browser — enter the duration and a poster yourself.');
    }, 15000);

    function finish(message) {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      URL.revokeObjectURL(objectUrl);
      video.removeAttribute('src');
      say(message);
    }

    video.preload = 'metadata';
    video.muted = true;
    video.playsInline = true;
    video.src = objectUrl;

    video.addEventListener('error', function () {
      finish('This video could not be read here — enter the duration and a poster yourself.');
    });

    video.addEventListener('loadedmetadata', function () {
      if (isFinite(video.duration) && video.duration > 0) {
        durationInput.value = clock(video.duration);
        // A frame a little into the message, so it is not the fade-in.
        video.currentTime = Math.min(video.duration / 2, Math.max(1, video.duration * 0.1));
      } else {
        finish('The duration of this video is unknown — enter it yourself.');
      }
    });

    video.addEventListener('seeked', function () {
      var width = video.videoWidth;
      var height = video.videoHeight;
      if (!width || !height) {
        finish('Duration filled in, but no poster frame could be captured.');
        return;
      }
      var scale = Math.min(1, 1280 / width);
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(width * scale);
      canvas.height = Math.round(height * scale);
      canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(function (blob) {
        if (!blob) {
          finish('Duration filled in, but no poster frame could be captured.');
          return;
        }
        if (!posterChosen) {
          try {
            var transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'poster.jpg', { type: 'image/jpeg' }));
            posterInput.files = transfer.files;
          } catch (e) {
            finish('Duration filled in, but the poster frame could not be attached — choose an image below.');
            return;
          }
        }
        finish(posterChosen
          ? 'Duration filled in from the video; your chosen poster will be used.'
          : 'Duration filled in and a poster frame captured from the video.');
      }, 'image/jpeg', 0.82);
    });
  });
})();
