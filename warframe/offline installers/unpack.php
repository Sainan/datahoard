<?php
$setup_name = "Warframe.2025.10.14.09.16";

@mkdir($setup_name."_unpacked");

if (!file_exists($setup_name."_unpacked/Tools") && file_exists("$setup_name/$setup_name.exe"))
{
	passthru((DIRECTORY_SEPARATOR == "/" ? "wine " : "")."innounp.exe $setup_name/$setup_name.exe -x");
	rename("{localappdata}/Warframe/Downloaded/Public/Tools", $setup_name."_unpacked/Tools");
	rmdir("{localappdata}/Warframe/Downloaded/Public");
	rmdir("{localappdata}/Warframe/Downloaded");
	rmdir("{localappdata}/Warframe");
	rmdir("{localappdata}");
	unlink("install_script.iss");
}

$fhs = [];
foreach (scandir($setup_name) as $file)
{
	$i = strpos($file, ".b");
	if ($i !== false)
	{
		$i = (int)substr($file, $i + 2);
		$fhs[$i] = fopen($setup_name."/".$file, "rb");
	}
}

$read_internal_index = 0;
$read_internal_offset = 0;
function read(int $size): string
{
	global $fhs, $read_internal_index, $read_internal_offset;
	//echo "Reading $size bytes from chunk $read_internal_index\n";
	$str = array_key_exists($read_internal_index, $fhs) ? fread($fhs[$read_internal_index], $size) : "";
	$read_internal_offset += strlen($str);
	if ($read_internal_offset == 2147483648)
	{
		++$read_internal_index;
		$read_internal_offset = 0;
	}
	else if (strlen($str) == 0)
	{
		assert($size != 0);
		echo "Chunk $read_internal_index exhausted at offset $read_internal_offset\n";
		$str = str_repeat("\0", $size);
	}
	/*while (strlen($str) != $size)
	{
		++$read_internal_index;
		//echo "Insufficient data; reading from chunk $read_internal_index\n";
		$str .= fread($fhs[$read_internal_index], $size - strlen($str));
	}*/
	return $str;
}

$toc = [];
$toc_length = unpack("v", read(2))[1];
for ($i = 0; $i != $toc_length; ++$i)
{
	$path_length = unpack("C", read(1))[1];
	$path = read($path_length);
	$size = unpack("P", read(8))[1];
	array_push($toc, [ "path" => $path, "size" => $size ]);
}

foreach ($toc as $file)
{
	echo "> ".$file["path"]."\n";
	@mkdir(dirname($setup_name."_unpacked".$file["path"]), 0777, true);

	// Raw extract
	$fh = fopen($setup_name."_unpacked".$file["path"], "wb");
	assert($fh);
	$remaining = $file["size"];
	while ($remaining != 0)
	{
		$chunk = read($remaining);
		$remaining -= strlen($chunk);
		if (strlen($chunk) != $file["size"])
		{
			echo "Got ".strlen($chunk)." bytes, remaining=".$remaining."\n";
		}
		fwrite($fh, $chunk);
	}
	fclose($fh);

	if (true)
	{
		// Fixup
		if (str_ends_with($file["path"], ".lzma"))
		{
			echo "Decompressing...\n";
			passthru("xz --format=lzma --decompress ".$setup_name."_unpacked".$file["path"]." --stdout > ".$setup_name."_unpacked".substr($file["path"], 0, -38));
			unlink($setup_name."_unpacked".$file["path"]);
		}
		else
		{
			assert(str_ends_with($file["path"], ".bulk"));
			rename($setup_name."_unpacked".$file["path"], $setup_name."_unpacked".substr($file["path"], 0, -38));
		}

		// Verify integrity
		if (substr($file["path"], -37, 32) != strtoupper(md5_file($setup_name."_unpacked".substr($file["path"], 0, -38))))
		{
			echo "Checksum mismatches\n";
			rename($setup_name."_unpacked".substr($file["path"], 0, -38), $setup_name."_unpacked".substr($file["path"], 0, -38).".part");
		}
	}
}
