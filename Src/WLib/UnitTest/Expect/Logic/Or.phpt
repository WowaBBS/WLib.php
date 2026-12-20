<?
NameSpace WLib\UnitTest\Expect\Logic;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Or Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Logic';
  Const Name ='Or';
  Const Names=['Or'];

  Var $Expects=[];

  Function __Construct(Array $Args=[])
  {
    $this->Expects=$this->_List($Args['Expects']?? []);
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    $Expects=Array_Map(Fn($Spec)=>\WLib\UnitTest\T_Expect::FromArray($Spec), $Args);
    Return New Self(['Expects'=>$Expects]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    $Reasons=Null;
    ForEach($this->Expects As $Expect)
    {
      $Diff=$Expect->Match($Actual, $Path, $Root);
      If($Diff->State===True)
        Return $this->_Pass();
      If($Reasons===Null)
        $Reasons=[];
      $Reasons[]=$Diff->Reason;
    }
    Return $this->_Fail($Path, $Actual, 'none of the expectations matched', $Reasons?? []);
  }

  Function Describe():Array
  {
    Return $this->_DescribeList($this->Expects, 'any of (', ')');
  }

  Function ToArray():Array
  {
    $List=Array_Map(Fn($Expect)=>$Expect->ToArray(), $this->Expects);
    Return Array_Merge([Self::Name], $List);
  }
}
