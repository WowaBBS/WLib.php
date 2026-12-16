<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Skip: the value is not compared at all (never differs).

Class T_Any Extends \WLib\UnitTest\T_Compare
{
  Function __Construct(Array $Args=[]) {}

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    Return Null;
  }
}
