<? NameSpace WLib\Log;
  Use \WLib\System\T_ThreadVars As ThreadVars;

  class Logger
  {
    Static Function Get():C_Logger { Return ThreadVars::Get(Static::class)?? ThreadVars::Init(Static::class, Static::_Get()); }
    Static Function _Get():C_Logger { Return \WLib\Object\C_Loader::Get()->_GetLogger(); }
    
    Static Function LogItem($LogLevel, ...$Args):T_Item { Return Self::Get()->Log($LogLevel, ...$Args); }
    
    Static Function Debug     (...$Args):T_Item { Return Self::LogItem('Debug'    , ...$Args); }
    Static Function Progress  (...$Args):T_Item { Return Self::LogItem('Progress' , ...$Args); }
    Static Function Log       (...$Args):T_Item { Return Self::LogItem('Log'      , ...$Args); }
    Static Function Note      (...$Args):T_Item { Return Self::LogItem('Note'     , ...$Args); }
    Static Function Warning   (...$Args):T_Item { Return Self::LogItem('Warning'  , ...$Args); }
    Static Function Error     (...$Args):T_Item { Return Self::LogItem('Error'    , ...$Args); }
    Static Function Fatal     (...$Args):T_Item { Return Self::LogItem('Fatal'    , ...$Args); }
    Static Function Dump      ($Vars, $Limit=-1):T_Item { Return Self::Debug()->Dump($Vars, $Limit=-1); }
  }
