<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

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

Class T_Identity Extends \WLib\UnitTest\T_Compare
{
  Function __Construct(Array $Args=[]) {}

  Function Identical($a, $b):T_Diff
  {
    If($a===$b) Return $this->_Result(True, 'Sharp', $a, $b);
    $z=$a==$b;
    If(GetType($a)!==GetType($b))
      Return $this->_Result($z? Null:False, 'Type', $a, $b, ['values have different types']);
    If(Is_Float($a) && !$z)
    {
      If(Is_Nan($a) && Is_Nan($b)) Return $this->_Result(True, 'Float/Nan', $a, $b);
      If(Is_Infinite($a) && Is_Infinite($b)) Return $this->_Result(True, 'Float/Inf', $a, $b);
      If((String)$a===(String)$b)
      {
        $Debug=[
          'Bin'=>[Bin2Hex(Pack('d', $a)),
                  Bin2Hex(Pack('d', $b))],
          'Fmt'=>[Number_Format($a, 20, '.', ''),
                  Number_Format($b, 20, '.', '')],
        ];
        Return $this->_Result(False, 'Float/StrEquals', $a, $b, $Debug);
      }
    }
    Return $this->_Result($z? Null:False, 'UnKnown', $a, $b);
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    If($Expected===$Actual)
      Return Null; // fast path: no result object for identical values

    $Diff=$this->Identical($Expected, $Actual);
    If($Diff->State===True)
      Return Null;
    $Diff->Path=$Path;
    Return $Diff;
  }

  Protected Function _Result($State, String $Reason, $a, $b, Array $Debug=[]):T_Diff
  {
    Return New T_Diff([
      'Expected'=>$a,
      'Actual'  =>$b,
      'Reason'  =>$Reason,
      'Level'   =>$State===Null? 'Warning':'Error',
      'State'   =>$State,
      'Debug'   =>$Debug,
    ]);
  }
}
