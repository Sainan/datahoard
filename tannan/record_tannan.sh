while [[ 1 ]]; do
	TZ=Asia/Tokyo ffmpeg -i "https://tannan.mediaservice.jp:7910/" -vn -c:a copy -f segment -segment_time 3600 -segment_atclocktime 1 -reset_timestamps 1 -strftime 1 "tannan-%Y-%m-%d-%H%M%S.mp3"
done
