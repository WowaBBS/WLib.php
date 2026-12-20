<?
NameSpace WLib\UnitTest\Expect\Logic;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_And Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Logic';
  Const Name ='And';
  Const Names=['And'];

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
    ForEach($this->Expects As $Expect)
    {
      $Diff=$Expect->Match($Actual, $Path, $Root);
      If($Diff->State!==True)
        Return $Diff;
    }
    Return $this->_Pass();
  }

  Function Describe():Array
  {
    Return $this->_DescribeList($this->Expects, 'all of (', ')');
  }

  Function ToArray():Array
  {
    $List=Array_Map(Fn($Expect)=>$Expect->ToArray(), $this->Expects);
    Return Array_Merge([Self::Name], $List);
  }
}
