<?php
declare(strict_types=1);
require_once __DIR__.'/access.php';

const TYPES = ['notes'=>'Notes','exercise'=>'Exercise','video'=>'YouTube video','pdf'=>'PDF'];

function videoKey(string $url): ?string {
    $parts=parse_url(trim($url));
    if (!in_array($parts['scheme'] ?? '',['https','http'],true)) return null;
    $host=strtolower($parts['host'] ?? '');
    $path=$parts['path'] ?? '';
    $key='';
    if ($host==='youtu.be') $key=substr($path,1);
    elseif (in_array($host,['youtube.com','www.youtube.com','m.youtube.com','www.youtube-nocookie.com'],true)) {
        if ($path==='/watch') {
            parse_str($parts['query'] ?? '',$args);
            $key=$args['v'] ?? '';
        } elseif (str_starts_with($path,'/embed/')) $key=substr($path,7);
    }
    return is_string($key) && preg_match('/^[\w-]{11}$/D',$key) ? $key : null;
}

function pdfFolder(): string {
    return __DIR__.'/../storage/'.(getenv('COURSE_TEST_DB')==='1'?'test-pdfs':'pdfs');
}
function pdfPath(?string $name): ?string {
    return preg_match('/^[a-f0-9]{32}\.pdf$/D',$name ?? '') ? pdfFolder().'/'.$name : null;
}
function uploadPdf(array $file): array {
    $temp=$file['tmp_name'] ?? '';
    if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || !is_uploaded_file($temp) ||
        $file['size']>10485760 || strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='pdf' ||
        mime_content_type($temp)!=='application/pdf' || file_get_contents($temp,false,null,0,5)!=='%PDF-' ||
        !str_contains(file_get_contents($temp,false,null,max(0,$file['size']-1024)),'%%EOF')) {
        throw new DomainException('Select a valid PDF up to 10 MB.');
    }
    $name=bin2hex(random_bytes(16)).'.pdf';
    if (!is_dir(pdfFolder()) && !mkdir(pdfFolder(),0700,true)) throw new DomainException('PDF storage unavailable.');
    if (!move_uploaded_file($temp,pdfPath($name))) throw new DomainException('Upload failed. Try again.');
    return [$name,'application/pdf',$file['size']];
}

function manageLesson(int $course,int $owner): void {
    $action=post('action');
    $id=(int)post('lesson');
    $newFile=$obsolete=null;
    db()->beginTransaction();
    try {
        // Serialize outline changes so concurrent moves cannot duplicate positions.
        if (!query("SELECT id FROM courses WHERE seller_id=? AND id=? AND status!='archived' FOR UPDATE",
            [$owner,$course])->fetchColumn()) throw new DomainException('Course unavailable.');
        $items=query('SELECT * FROM materials WHERE course_id=? ORDER BY position,id',[$course])->fetchAll();
        $ids=array_column($items,'id');
        $index=array_search($id,$ids,true);
        if (($id || $action!=='save') && $index===false) throw new DomainException('Lesson unavailable.');
        $old=$id ? $items[$index] : null;
        if ($action==='delete') {
            query('DELETE FROM materials WHERE course_id=? AND id=?',[$course,$id]);
            array_splice($ids,$index,1);
            $obsolete=$old['file_path'];
        } elseif (in_array($action,['up','down'],true)) {
            $to=$index+($action==='up'?-1:1);
            if (isset($ids[$to])) [$ids[$to],$ids[$index]]=[$id,$ids[$to]];
        } elseif ($action==='save') {
            $title=post('title');
            $kind=post('kind');
            $content=post('content');
            if (!$title || mb_strlen($title)>150 || !isset(TYPES[$kind])) throw new DomainException('Enter a title and choose a lesson type.');
            $file=[null,null,null];
            if ($kind==='pdf') {
                $content='';
                $upload=$_FILES['file'] ?? [];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
                    $file=uploadPdf($upload);
                    $newFile=$file[0];
                } elseif (($old['kind'] ?? '')==='pdf') {
                    $file=[$old['file_path'],$old['mime_type'],$old['file_size']];
                } else throw new DomainException('Choose a PDF file.');
            } elseif ($kind==='video') {
                $key=videoKey($content);
                if (!$key) throw new DomainException('Enter a valid YouTube watch, share or embed link.');
                $content='https://www.youtube.com/watch?v='.$key;
            } elseif ($content==='' || mb_strlen($content)>15000) throw new DomainException('Enter up to 15,000 characters of lesson text.');
            $args=[$title,$kind,$content,(int)(post('preview')==='1'),...$file,$course];
            if ($old) {
                query('UPDATE materials SET title=?,kind=?,content=?,is_preview=?,file_path=?,mime_type=?,file_size=?
                    WHERE course_id=? AND id=?',[...$args,$id]);
                if ($file[0]!==$old['file_path']) $obsolete=$old['file_path'];
            } else {
                query('INSERT INTO materials(title,kind,content,is_preview,file_path,mime_type,file_size,course_id,position)
                    VALUES (?,?,?,?,?,?,?,?,?)',[...$args,count($ids)+1]);
            }
        } else throw new DomainException('Unknown lesson action.');
        foreach ($ids as $n=>$lesson) {
            query('UPDATE materials SET position=? WHERE id=? AND course_id=? AND position<>?',[$n+1,$lesson,$course,$n+1]);
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        if ($newFile) unlink(pdfPath($newFile));
        throw $e;
    }
    if (($path=pdfPath($obsolete)) && is_file($path)) unlink($path);
}

function renderLesson(array $item): void {
    if ($item['kind']==='video') {
        $key=videoKey($item['content']);
        if (!$key) { echo '<p>Video unavailable.</p>'; return; }
        ?>
        <iframe class="video" title="<?= esc($item['title']) ?>" src="https://www.youtube-nocookie.com/embed/<?= $key ?>" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        <a href="https://www.youtube.com/watch?v=<?= $key ?>" target="_blank" rel="noopener">Watch on YouTube ↗</a>
        <?php
    } elseif ($item['kind']==='pdf') {
        if (!is_file(pdfPath($item['file_path']) ?? '')) { echo '<p>PDF unavailable. Contact the seller.</p>'; return; }
        ?>
        <iframe class="document" title="<?= esc($item['title']) ?>" src="pdf.php?id=<?= $item['id'] ?>"></iframe>
        <a href="pdf.php?id=<?= $item['id'] ?>&amp;download=1">Download PDF</a>
        <?php
    } else echo '<div class="lesson-text">'.esc($item['content']).'</div>';
}
