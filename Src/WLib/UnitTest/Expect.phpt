<?
NameSpace WLib\UnitTest;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Compare/Diff');
  $Loader->Load_Type('/UnitTest/Compare/Root');

//****************************************************************
// Expected value object. A matcher defines how it compares itself
// with Actual; it is not a T_Compare comparer.
//
//   Match($Actual, $Path, $Root) -> T_Diff (Equal or failure)
//   Describe()                   -> array of message parts for T_Diff::Format()
//   ToArray()                    -> [canonical name, arg1, arg2, ...]
//
// Concrete matchers live in WLib\UnitTest\Expect\<Type>\ after their
// type. Each class overrides Type, Name and Names constants; C_Factory
// uses them to resolve both Latin names and symbols, with an optional
// Type. prefix.

Class T_Expect
{
  Const Type ='';
  Const Name ='';
  Const Names=[];

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff { Throw New \LogicException('T_Expect::Match() must be overridden'); }

  Function Describe():Array { Return ['expectation']; }

  Function ToArray():Array { Throw New \LogicException('T_Expect::ToArray() must be overridden'); }

  Static Function Create(Array $Args):T_Expect { Throw New \LogicException('T_Expect::Create() must be overridden'); }

  Static Function FromArray(Array $Spec):T_Expect
  {
    $Class='\WLib\UnitTest\Expect\C_Factory';
    If(!Class_Exists($Class))
      \WLib\Object\C_Loader::Get()->Load_Class('/UnitTest/Expect/Factory');
    Return $Class::Get()->FromArray($Spec);
  }

  Protected Function _Pass():TCompareDiff { Return TCompareDiff::Equal(); }
  Protected Function _Fail(String $Path, $Actual, $Reason, Array $Debug=[]):TCompareDiff { Return TCompareDiff::Make($Path, $this, $Actual, $Reason, False, $Debug); }

  Protected Function _DescribeList(Array $List, String $Prefix, String $Suffix):Array
  {
    $Parts=[$Prefix];
    $First=True;
    ForEach($List As $Expect)
    {
      If(!$First)
        $Parts[]=', ';
      $Parts=Array_Merge($Parts, $Expect->Describe());
      $First=False;
    }
    $Parts[]=$Suffix;
    Return $Parts;
  }

  Protected Function _List(Array $Expects):Array
  {
    ForEach($Expects As $Expect)
      If(!($Expect InstanceOf T_Expect))
        Throw New \InvalidArgumentException('Expectation object required');
    Return $Expects;
  }

  //****************************************************************
  // Factories

  Static Function Is             (String ...$Types                        ):Expect\Type\T_Is                { Return New Expect\Type\T_Is                (['Types'     =>$Types     ]); }
  Static Function InstanceOf     (String   $Class                         ):Expect\Type\T_InstanceOf        { Return New Expect\Type\T_InstanceOf        (['Class'     =>$Class     ]); }
  Static Function Contains       (         $Value                         ):Expect\Value\T_Contains         { Return New Expect\Value\T_Contains         (['Value'     =>$Value     ]); }
  Static Function StringContains (String   $Substring                     ):Expect\String\T_StringContains  { Return New Expect\String\T_StringContains  (['Substring' =>$Substring ]); }
  Static Function ArrayContains  (         $Value                         ):Expect\Array\T_ArrayContains    { Return New Expect\Array\T_ArrayContains    (['Value'     =>$Value     ]); }
  Static Function HasKey         (         $Key                           ):Expect\Array\T_HasKey           { Return New Expect\Array\T_HasKey           (['Key'       =>$Key       ]); }
  Static Function Regex          (String   $Pattern                       ):Expect\String\T_Regex           { Return New Expect\String\T_Regex           (['Pattern'   =>$Pattern   ]); }
  Static Function Predicate      (Callable $Predicate, String $Description):Expect\Value\T_Predicate        { Return New Expect\Value\T_Predicate        (['Predicate' =>$Predicate, 'Description'=>$Description]);  }
  Static Function Positive       (                                        ):Expect\Number\T_Positive        { Return New Expect\Number\T_Positive        (                           ); }
  Static Function And            (Array    $Expects                       ):Expect\Logic\T_And              { Return New Expect\Logic\T_And              (['Expects'   =>$Expects   ]); }
  Static Function Or             (Array    $Expects                       ):Expect\Logic\T_Or               { Return New Expect\Logic\T_Or               (['Expects'   =>$Expects   ]); }
  Static Function Not            (T_Expect $Expect                        ):Expect\Logic\T_Not              { Return New Expect\Logic\T_Not              (['Expect'    =>$Expect    ]); }
  Static Function Equals         (         $Value                         ):Expect\Compare\T_Equals         { Return New Expect\Compare\T_Equals         (['Value'     =>$Value     ]); }
  Static Function NotEquals      (         $Value                         ):Expect\Compare\T_NotEquals      { Return New Expect\Compare\T_NotEquals      (['Value'     =>$Value     ]); }
  Static Function Greater        (         $Value                         ):Expect\Compare\T_Greater        { Return New Expect\Compare\T_Greater        (['Value'     =>$Value     ]); }
  Static Function GreaterOrEqual (         $Value                         ):Expect\Compare\T_GreaterOrEqual { Return New Expect\Compare\T_GreaterOrEqual (['Value'     =>$Value     ]); }
  Static Function Less           (         $Value                         ):Expect\Compare\T_Less           { Return New Expect\Compare\T_Less           (['Value'     =>$Value     ]); }
  Static Function LessOrEqual    (         $Value                         ):Expect\Compare\T_LessOrEqual    { Return New Expect\Compare\T_LessOrEqual    (['Value'     =>$Value     ]); }
  Static Function Between        (         $From, $To                     ):Expect\Compare\T_Between        { Return New Expect\Compare\T_Between        (['From'=>$From, 'To'=>$To ]); }
}
