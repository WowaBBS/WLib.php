<?
  If(!IsSet($Factory))
  {
    for($F=__FILE__; $F;) if(@include($F=DirName($F)).'/Using.php') break;

    $Loader->GetLogger()->ScriptLog();
    $Loader->AutoDispose();
    
    $Factory=$Loader->Create_Object('/FS/Driver/Factory');

    $Dispose = new class{ //TODO: RAII (Resource Acquisition Is Initialization)
      Function __Destruct()
      {
        Global $Factory;
        $Factory->Dispose();
      }
    };
  }
  

//$FS=$Factory->Create('System');
