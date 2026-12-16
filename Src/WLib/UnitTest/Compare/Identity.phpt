<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');
  $Loader->Load_Type('/UnitTest/Compare/Number');

//****************************************************************
// Strict identity (===) with the historical WLib diagnostics.
//
//   Identical($a,$b) -> T_Diff (Path is set by _Diff):
//     State = True  - identical
//     State = Null  - loosely equal but not identical (Level Warning)
//     State = False - values differ
//
// Two NaNs count as identical (NaN === NaN is False in PHP, but this
// comparer treats them as identical, so Same(NAN,NAN) passes).
// Equal-but-distinct objects/arrays are State Null, not identical.
// Actual Int/Float pairs are delegated to T_Number with Strict=True and
// Delta=Null; its Diff() returns the same T_Diff states.

Class T_Identity Extends \WLib\UnitTest\T_Compare
{
  Static $Number=Null; // T_Number with Strict=True and Delta=Null

  Function __Construct(Array $Args=[]) {}

  Function Identical($a, $b):T_Diff
  {
    If($a===$b)
      Return T_Diff::Make('', $a, $b, 'Sharp', True);
    If((Is_Int($a)||Is_Float($a)) && (Is_Int($b)||Is_Float($b)))
      Return (Self::$Number??=New T_Number(['Strict'=>True]))->Diff($a, $b);
    $z=$a==$b;
    If(GetType($a)!==GetType($b))
      Return T_Diff::Make('', $a, $b, 'Type', $z? Null:False, ['values have different types']);
    Return T_Diff::Make('', $a, $b, 'UnKnown', $z? Null:False);
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    If($Expected===$Actual)
      Return T_Diff::Equal(); // fast path: shared result for identical values
    If((Is_Int($Expected)||Is_Float($Expected))
      && (Is_Int($Actual)||Is_Float($Actual)))
      Return (Self::$Number??=New T_Number(['Strict'=>True]))->Diff($Expected, $Actual, $Path);

    $Diff=$this->Identical($Expected, $Actual);
    If($Diff->State===True)
      Return T_Diff::Equal();
    $Diff->Path=$Path;
    Return $Diff;
  }

}
