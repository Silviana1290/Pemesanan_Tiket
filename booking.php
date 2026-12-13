<?php $id=(int)($_GET['id']??0);header('Location: '.($id>0?'book.php?id='.$id:'index.php'));exit;
