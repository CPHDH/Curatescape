<?php
class Curatescape_View_Helper_CuratescapeCache extends Zend_View_Helper_Abstract{
	public function CuratescapeCache(){
		return $this;
	}
	public function Config($seconds = 300){
		if(!$this->cachablePath()) return null;
		if(current_user()){
			header('Cache-Control: private, no-store');
			return null;
		}
		header('Cache-Control: public, max-age='.intval($seconds).', stale-if-error=86400');
	}
	private function FileIsCurrent($filepath, $maxSeconds){
		return boolval( time()-filemtime($filepath) < intval($maxSeconds) );
	}
	public function GetCacheFile($filepath, $maxSeconds = 0, $bypassLoggedIn = true){
		if(
			/* $maxSeconds = '0' means cache is disabled, return false and generate from db */
			!boolval($maxSeconds) ||
			($bypassLoggedIn && !$this->cachablePath()) || // false = path and login checks don't apply (/admin/)
			($bypassLoggedIn && current_user()) ||
			!file_exists($filepath) ||
			!is_readable($filepath) ||
			!$this->FileIsCurrent($filepath, $maxSeconds)
		) return false;
		if($content = file_get_contents($filepath)) return $content;
		return false;
	}
	public function WriteCacheFile($filepath, $content = '', $bypassPathCheck = false){
		if(!$bypassPathCheck && !$this->cachablePath()) return false;
		if(!is_dir(_CURATESCAPE_CACHE_DIR_) && !mkdir(_CURATESCAPE_CACHE_DIR_, 0755, true)) return false;
		$this->SweepTempFiles($filepath);
		// write beside the target and rename over it
		if($tmp = @tempnam(dirname($filepath), basename($filepath).'.')){
			// full disk gives a short count rather than false
			$complete = file_put_contents($tmp, $content) === strlen((string) $content);
			if($complete && @rename($tmp, $filepath)){
				@chmod($filepath, 0644); // tempnam() creates at 0600
				return true;
			}
			@unlink($tmp);
			if(!$complete) return false;
		}
		// if no temp file or no rename, fall back to writing in place
		if(!file_exists($filepath)){
			return boolval(file_put_contents($filepath, $content));
		}
		if(!is_writable($filepath)) return false;
		return boolval(file_put_contents($filepath, $content));
	}
	/*
	** Remove stranded temp files.
	** Matches cache file with suffix after extension
	** Age floor prevents deleting an in-use temp file
	*/
	private function SweepTempFiles($filepath, $maxAgeSeconds = 3600){
		foreach(glob($filepath.'.*') ?: array() as $tmp){
			if(is_file($tmp) && (time() - filemtime($tmp)) > $maxAgeSeconds){
				@unlink($tmp);
			}
		}
	}
	public function dispatchRefreshJobs($refreshDashboard = false){
		set_option('curatescape_web_root', WEB_ROOT);
		try {
			$jobDispatcher = Zend_Registry::get('bootstrap')->getResource('jobs');
			$jobDispatcher->sendLongRunning('Curatescape_Job_RefreshJsonCache');
			if($refreshDashboard) $jobDispatcher->sendLongRunning('Curatescape_Job_RefreshDashboardCache');
		} catch (Throwable $e) {
			try {
				$jobDispatcher = Zend_Registry::get('job_dispatcher');
				$jobDispatcher->send('Curatescape_Job_RefreshJsonCache');
				if($refreshDashboard) $jobDispatcher->send('Curatescape_Job_RefreshDashboardCache');
			} catch (Throwable $e) {
				(new Curatescape_Job_RefreshJsonCache([], null))->perform();
				if($refreshDashboard) (new Curatescape_Job_RefreshDashboardCache([], null))->perform();
			}
		}
	}
	public function CacheBustManual($filepath, $afterSave = false){ 
		if( $afterSave ||
			(
				current_user() && 
				is_allowed('Settings', 'edit') &&
				isset($_GET['curatescape_cache_break'])
			) 
		){
			file_put_contents($filepath, null);
			// ?output=mobile-json&curatescape_cache_break=debug
			if(isset($_GET['curatescape_cache_break']) && $_GET['curatescape_cache_break'] == 'debug'){
				date_default_timezone_set("UTC");
				$timeUpdated = date('H:i:s');
				$webpath = WEB_FILES . '/curatescape/' . basename($filepath);
				$livefeed = current_url(array('output'=>'mobile-json', 'curatescape_cache_break'=>'live'));
				echo '<code><ul><li>'.implode('</li><li>', array( 
					__('API Endpoint: %s', '<a href="'.$livefeed.'">'.str_replace('&curatescape_cache_break=live','',$livefeed).'</a>'),
					__('Cache file path (WEB): %s', '<a href="'.$webpath.'">'.$webpath.'</a>' ),
					__('Cache file path (SERVER): %s', $filepath ),
					__('Cache file exists: %s', boolval(file_exists($filepath)) ? 'YES' : 'NO' ),
					__('Cache file is readable: %s', boolval(is_readable($filepath)) ? 'YES' : 'NO' ),
					__('Cache file is writable: %s', boolval(is_writable($filepath)) ? 'YES' : 'NO' ),
					__('Cache file size (as of %1s UTC): %2s bytes', $timeUpdated, filesize($filepath) ),
				)).'</li></ul></code>';
				exit;
			 }
		}
	}
	private function cachablePath(){
		// this protects against caching the wrong content (e.g. json results with query params)
		$base = parse_url(WEB_ROOT, PHP_URL_PATH); // subdirectory prefix, if any
		$requestUri = $_SERVER['REQUEST_URI'];
		if($base && str_starts_with($requestUri, $base)){
			$requestUri = substr($requestUri, strlen($base));
		}
		// browse endpoints (exact match guards against query-param variants)
		if($requestUri === '/items/browse?output=mobile-json') return true;
		if($requestUri === '/tours/browse?output=mobile-json') return true;
		// individual show endpoints: integer ID in path, no extra query params
		return boolval(preg_match('#^/(items|tours)/show/\d+\?output=mobile-json$#', $requestUri));
	}
}