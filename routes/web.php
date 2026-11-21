<?php

/*
| Rute global sengaja kosong. Setiap modul mendaftarkan rutenya sendiri:
|   app/Modules/Auth/routes/guest.php   (/, /masuk, /keluar)
|   app/Modules/{Modul}/routes/web.php  (otomatis memakai middleware web + auth)
| Lihat App\Shared\Module\ModuleServiceProvider.
*/
