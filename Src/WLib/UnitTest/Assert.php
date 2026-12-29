<? NameSpace WLib\UnitTest;

Use \WLib\UnitTest\Log\T_Expect;
Use \WLib\UnitTest\Log\T_RegExp;

//****************************************************************
// Static facade, the same shape as WLib\Log\Logger:
//
//   Logger::Debug(...)  -> C_Loader::Get()->GetLogger() -> T_Item
//   Assert::True(...)   -> C_Assert::Get()              -> Bool (True = failed)
//
// It does not keep state of its own: the current C_Assert is a
// singleton, and C_UnitTest_Context points it at the running test.

class Assert
{
  Static Function Get():C_Assert { Return C_Assert::Get(); }

  Static Function LogRegExp(String $Pattern):T_RegExp
  {
    Return C_Assert::LogRegExp($Pattern);
  }

  Static Function ExpectLog(String $MinLevel='Warning', Array $Expected=[], String $Message=''):T_Expect
  {
    Return Self::Get()->ExpectLog($MinLevel, $Expected, $Message);
  }

  Static Function SetContext(?I_Report $Context):C_Assert { Return Self::Get()->SetContext($Context); }

  Static Function Reset():C_Assert { Return Self::Get()->Reset(); }

  Static Function Comparer($Comparer=Null):C_Assert { Return Self::Get()->Comparer($Comparer); }

  Static Function Ok($Condition, $Message=''):Bool { Return Self::Get()->Ok($Condition, $Message); }

  Static Function True       ($Value, $Message=''):Bool { Return Self::Get()->True       ($Value, $Message); }
  Static Function False      ($Value, $Message=''):Bool { Return Self::Get()->False      ($Value, $Message); }
  Static Function Null       ($Value, $Message=''):Bool { Return Self::Get()->Null       ($Value, $Message); }

  Static Function Equals     ($Expected, $Actual, $Message='', $Comparer=Null):Bool { Return Self::Get()->Equals     ($Expected, $Actual, $Message, $Comparer); }
  Static Function NotEquals  ($Expected, $Actual, $Message='', $Comparer=Null):Bool { Return Self::Get()->NotEquals  ($Expected, $Actual, $Message, $Comparer); }
  Static Function Same       ($Expected, $Actual, $Message=''                ):Bool { Return Self::Get()->Same       ($Expected, $Actual, $Message); }
  Static Function NotSame    ($Expected, $Actual, $Message=''                ):Bool { Return Self::Get()->NotSame    ($Expected, $Actual, $Message); }

  Static Function EqualsWithDelta($Expected, $Actual, $Delta, $Message='', $Comparer=Null):Bool
  {
    Return Self::Get()->EqualsWithDelta($Expected, $Actual, $Delta, $Message, $Comparer);
  }

  Static Function Throws(Callable $CallBack, String $Class=\Throwable::class,
    ?String $ExceptionMessage=Null, ?Int $ExceptionCode=Null, String $Message=''):Bool
  {
    Return Self::Get()->Throws($CallBack, $Class, $ExceptionMessage, $ExceptionCode, $Message);
  }
}
